<?php
/**
 * /api/admin/tasks.php
 * REST API for Task Assignment, Task Management, and Task Progress Monitoring (Admin only).
 */

require_once __DIR__ . '/../../includes/auth.php';

$admin = require_api_auth('admin');
require_api_csrf();

$pdo = get_db();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

switch ($method) {
    case 'GET':
        handle_get_tasks($pdo);
        break;
    case 'POST':
        handle_assign_task($pdo, $admin);
        break;
    case 'PUT':
        handle_update_or_review_task($pdo, $admin);
        break;
    case 'DELETE':
        handle_delete_task($pdo, $admin);
        break;
    default:
        json_response(false, 'Method not allowed.', [], 405);
}

function handle_get_tasks(PDO $pdo): void
{
    if (isset($_GET['id'])) {
        $assignmentId = (int) $_GET['id'];
        $stmt = $pdo->prepare(
            "SELECT ta.id AS assignment_id, ta.task_id, ta.assignee_type, ta.employee_id, ta.team_leader_id,
                    ta.assigned_at, ta.status, ta.progress_note, ta.completed_at, ta.reviewed_by, ta.reviewed_at, ta.review_note,
                    t.title, t.description, t.instructions, t.priority, t.deadline, t.created_at,
                    COALESCE(e.employee_code, tl.leader_code) AS employee_code,
                    COALESCE(e.full_name, u_tl.full_name) AS employee_name,
                    COALESCE(e.department, tl.department) AS department,
                    COALESCE(e.designation, tl.designation) AS designation,
                    u_by.full_name AS assigned_by_name, u_by.role AS assigned_by_role,
                    u_rev.full_name AS reviewed_by_name
             FROM task_assignments ta
             INNER JOIN tasks t ON t.id = ta.task_id
             LEFT JOIN employees e ON e.id = ta.employee_id
             LEFT JOIN users u_tl ON u_tl.id = ta.team_leader_id
             LEFT JOIN team_leaders tl ON tl.user_id = u_tl.id
             INNER JOIN users u_by ON u_by.id = ta.assigned_by
             LEFT JOIN users u_rev ON u_rev.id = ta.reviewed_by
             WHERE ta.id = ? LIMIT 1"
        );
        $stmt->execute([$assignmentId]);
        $task = $stmt->fetch();

        if (!$task) {
            json_response(false, 'Task assignment not found.', [], 404);
        }

        $logStmt = $pdo->prepare(
            "SELECT tpl.*, u.full_name AS changed_by_name
             FROM task_progress_logs tpl
             LEFT JOIN users u ON u.id = tpl.changed_by
             WHERE tpl.assignment_id = ?
             ORDER BY tpl.created_at DESC, tpl.id DESC"
        );
        $logStmt->execute([$assignmentId]);
        $logs = $logStmt->fetchAll();

        json_response(true, 'Task details loaded.', [
            'task' => $task,
            'progress_logs' => $logs,
        ]);
    }

    $search = clean_string($_GET['search'] ?? '');
    $status = clean_string($_GET['status'] ?? '');
    $priority = clean_string($_GET['priority'] ?? '');
    $employeeId = (int) ($_GET['employee_id'] ?? 0);
    $overdueOnly = ($_GET['overdue'] ?? '') === '1';
    $reviewFilter = clean_string($_GET['reviewed'] ?? '');
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(50, max(1, (int) ($_GET['limit'] ?? 10)));
    $offset = ($page - 1) * $limit;
    $today = date('Y-m-d');

    $where = [];
    $params = [];

    if ($search !== '') {
        $where[] = '(t.title LIKE ? OR t.description LIKE ? OR COALESCE(e.full_name, u_tl.full_name) LIKE ? OR COALESCE(e.employee_code, tl.leader_code) LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like);
    }

    if (in_array($status, ['Pending', 'In Progress', 'Completed'], true)) {
        $where[] = 'ta.status = ?';
        $params[] = $status;
    }

    if (in_array($priority, ['High', 'Medium', 'Low'], true)) {
        $where[] = 't.priority = ?';
        $params[] = $priority;
    }

    if ($employeeId > 0) {
        $where[] = 'ta.employee_id = ?';
        $params[] = $employeeId;
    }

    if ($overdueOnly) {
        $where[] = "ta.status != 'Completed' AND t.deadline < ?";
        $params[] = $today;
    }

    if ($reviewFilter === '1') {
        $where[] = 'ta.reviewed_at IS NOT NULL';
    } elseif ($reviewFilter === '0') {
        $where[] = "ta.status = 'Completed' AND ta.reviewed_at IS NULL";
    }

    $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $countSql = "SELECT COUNT(*)
                 FROM task_assignments ta
                 INNER JOIN tasks t ON t.id = ta.task_id
                 LEFT JOIN employees e ON e.id = ta.employee_id
                 LEFT JOIN users u_tl ON u_tl.id = ta.team_leader_id
                 LEFT JOIN team_leaders tl ON tl.user_id = u_tl.id
                 {$whereSql}";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $listSql = "SELECT ta.id AS assignment_id, ta.task_id, ta.assignee_type, ta.employee_id, ta.team_leader_id,
                       ta.assigned_at, ta.status, ta.progress_note, ta.completed_at, ta.reviewed_at, ta.review_note,
                       t.title, t.description, t.instructions, t.priority, t.deadline,
                       COALESCE(e.employee_code, tl.leader_code) AS employee_code,
                       COALESCE(e.full_name, u_tl.full_name) AS employee_name,
                       COALESCE(e.department, tl.department) AS department,
                       u_by.full_name AS assigned_by_name, u_by.role AS assigned_by_role,
                       CASE WHEN ta.status != 'Completed' AND t.deadline < ? THEN 1 ELSE 0 END AS is_overdue
                FROM task_assignments ta
                INNER JOIN tasks t ON t.id = ta.task_id
                LEFT JOIN employees e ON e.id = ta.employee_id
                LEFT JOIN users u_tl ON u_tl.id = ta.team_leader_id
                LEFT JOIN team_leaders tl ON tl.user_id = u_tl.id
                INNER JOIN users u_by ON u_by.id = ta.assigned_by
                {$whereSql}
                ORDER BY
                    FIELD(ta.status, 'In Progress', 'Pending', 'Completed'),
                    t.deadline ASC,
                    ta.id DESC
                LIMIT {$limit} OFFSET {$offset}";

    $listParams = array_merge([$today], $params);
    $listStmt = $pdo->prepare($listSql);
    $listStmt->execute($listParams);
    $tasks = $listStmt->fetchAll();

    // Summary stats
    $sumStmt = $pdo->prepare(
        "SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN ta.status = 'Pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN ta.status = 'In Progress' THEN 1 ELSE 0 END) AS in_progress,
            SUM(CASE WHEN ta.status = 'Completed' THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN ta.status = 'Completed' AND ta.reviewed_at IS NULL THEN 1 ELSE 0 END) AS awaiting_review,
            SUM(CASE WHEN ta.status != 'Completed' AND t.deadline < ? THEN 1 ELSE 0 END) AS overdue
         FROM task_assignments ta
         INNER JOIN tasks t ON t.id = ta.task_id"
    );
    $sumStmt->execute([$today]);
    $summary = $sumStmt->fetch() ?: [];

    json_response(true, 'Tasks loaded successfully.', [
        'tasks' => $tasks,
        'summary' => [
            'total' => (int) ($summary['total'] ?? 0),
            'pending' => (int) ($summary['pending'] ?? 0),
            'in_progress' => (int) ($summary['in_progress'] ?? 0),
            'completed' => (int) ($summary['completed'] ?? 0),
            'awaiting_review' => (int) ($summary['awaiting_review'] ?? 0),
            'overdue' => (int) ($summary['overdue'] ?? 0),
        ],
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => max(1, (int) ceil($total / $limit)),
        ],
    ]);
}

function handle_assign_task(PDO $pdo, array $admin): void
{
    $input = get_json_input();

    $title = clean_string($input['title'] ?? '');
    $description = clean_string($input['description'] ?? '');
    $instructions = clean_string($input['instructions'] ?? '');
    $priority = clean_string($input['priority'] ?? 'Medium');
    $deadline = clean_string($input['deadline'] ?? '');
    $assigneeType = clean_string($input['assignee_type'] ?? 'employee');
    $employeeId = (int) ($input['employee_id'] ?? 0);
    $teamLeaderId = (int) ($input['team_leader_id'] ?? 0);

    if (!in_array($assigneeType, ['employee', 'team_leader'], true)) {
        json_response(false, 'Assignee type must be Employee or Team Leader.', [], 422);
    }

    if ($title === '' || $description === '' || $deadline === '') {
        json_response(false, 'Task title, description, and deadline are required.', [], 422);
    }

    if (!in_array($priority, ['High', 'Medium', 'Low'], true)) {
        json_response(false, 'Task priority must be High, Medium, or Low.', [], 422);
    }

    if (!validate_date($deadline)) {
        json_response(false, 'Please provide a valid deadline date (YYYY-MM-DD).', [], 422);
    }

    $assigneeName = '';
    $activityEmployeeId = null;

    if ($assigneeType === 'team_leader') {
        if ($teamLeaderId <= 0) {
            json_response(false, 'Please select a Team Leader to assign this task.', [], 422);
        }
        $tlStmt = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ? AND role = 'team_leader' AND is_active = 1 LIMIT 1");
        $tlStmt->execute([$teamLeaderId]);
        $leader = $tlStmt->fetch();
        if (!$leader) {
            json_response(false, 'Selected Team Leader was not found.', [], 404);
        }
        $assigneeName = $leader['full_name'] . ' (Team Leader)';
        $employeeId = null;
    } else {
        if ($employeeId <= 0) {
            json_response(false, 'Please select an employee to assign this task.', [], 422);
        }
        $empStmt = $pdo->prepare('SELECT id, full_name, employee_code FROM employees WHERE id = ? LIMIT 1');
        $empStmt->execute([$employeeId]);
        $employee = $empStmt->fetch();
        if (!$employee) {
            json_response(false, 'Selected employee was not found.', [], 404);
        }
        $assigneeName = $employee['full_name'];
        $activityEmployeeId = $employeeId;
        $teamLeaderId = null;
    }

    try {
        $pdo->beginTransaction();

        $taskStmt = $pdo->prepare(
            'INSERT INTO tasks (title, description, instructions, priority, deadline, created_by)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $taskStmt->execute([
            $title,
            $description,
            $instructions !== '' ? $instructions : null,
            $priority,
            $deadline,
            (int) $admin['id'],
        ]);
        $taskId = (int) $pdo->lastInsertId();

        $assignStmt = $pdo->prepare(
            "INSERT INTO task_assignments (task_id, assignee_type, employee_id, team_leader_id, assigned_by, status)
             VALUES (?, ?, ?, ?, ?, 'Pending')"
        );
        $assignStmt->execute([$taskId, $assigneeType, $employeeId, $teamLeaderId, (int) $admin['id']]);
        $assignmentId = (int) $pdo->lastInsertId();

        $logStmt = $pdo->prepare(
            "INSERT INTO task_progress_logs (assignment_id, changed_by, old_status, new_status, remarks)
             VALUES (?, ?, NULL, 'Pending', ?)"
        );
        $logStmt->execute([
            $assignmentId,
            (int) $admin['id'],
            $assigneeType === 'team_leader' ? 'Task assigned to Team Leader.' : 'Task assigned to employee.',
        ]);

        log_activity(
            $pdo,
            (int) $admin['id'],
            $activityEmployeeId,
            'task_assigned',
            "Assigned task '{$title}' ({$priority}) to {$assigneeName}."
        );

        $pdo->commit();

        json_response(true, "Task '{$title}' assigned to {$assigneeName} successfully.", [
            'assignment_id' => $assignmentId,
            'task_id' => $taskId,
        ], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Failed to assign task.', [], 500);
    }
}

function handle_update_or_review_task(PDO $pdo, array $admin): void
{
    $input = get_json_input();
    $action = clean_string($input['action'] ?? 'update');
    $assignmentId = (int) ($input['assignment_id'] ?? $input['id'] ?? 0);

    if ($assignmentId <= 0) {
        json_response(false, 'Valid task assignment ID is required.', [], 422);
    }

    $stmt = $pdo->prepare(
        "SELECT ta.*, t.title, COALESCE(e.full_name, u_tl.full_name) AS employee_name
         FROM task_assignments ta
         INNER JOIN tasks t ON t.id = ta.task_id
         LEFT JOIN employees e ON e.id = ta.employee_id
         LEFT JOIN users u_tl ON u_tl.id = ta.team_leader_id
         WHERE ta.id = ? LIMIT 1"
    );
    $stmt->execute([$assignmentId]);
    $existing = $stmt->fetch();

    if (!$existing) {
        json_response(false, 'Task assignment not found.', [], 404);
    }

    if ($action === 'review') {
        if ($existing['status'] !== 'Completed') {
            json_response(false, 'Only completed tasks can be reviewed.', [], 422);
        }

        $reviewNote = clean_string($input['review_note'] ?? '');

        try {
            $pdo->beginTransaction();

            $revStmt = $pdo->prepare(
                'UPDATE task_assignments SET reviewed_by = ?, reviewed_at = NOW(), review_note = ? WHERE id = ?'
            );
            $revStmt->execute([
                (int) $admin['id'],
                $reviewNote !== '' ? $reviewNote : 'Reviewed and approved by Admin.',
                $assignmentId,
            ]);

            log_activity(
                $pdo,
                (int) $admin['id'],
                $existing['employee_id'] ? (int) $existing['employee_id'] : null,
                'task_reviewed',
                "Reviewed completed task '{$existing['title']}' for {$existing['employee_name']}."
            );

            $pdo->commit();
            json_response(true, 'Completed task marked as reviewed.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            json_response(false, 'Failed to review task.', [], 500);
        }
    }

    // Standard Task Update
    $title = clean_string($input['title'] ?? '');
    $description = clean_string($input['description'] ?? '');
    $instructions = clean_string($input['instructions'] ?? '');
    $priority = clean_string($input['priority'] ?? 'Medium');
    $deadline = clean_string($input['deadline'] ?? '');
    $assigneeType = clean_string($input['assignee_type'] ?? $existing['assignee_type'] ?? 'employee');
    $employeeId = ($assigneeType === 'employee') ? (int) ($input['employee_id'] ?? $existing['employee_id']) : null;
    $teamLeaderId = ($assigneeType === 'team_leader') ? (int) ($input['team_leader_id'] ?? $existing['team_leader_id']) : null;
    $status = clean_string($input['status'] ?? $existing['status']);

    if ($title === '' || $description === '' || $deadline === '' || ($assigneeType === 'employee' && $employeeId <= 0) || ($assigneeType === 'team_leader' && $teamLeaderId <= 0)) {
        json_response(false, 'Title, description, deadline, and assignee are required.', [], 422);
    }
    if (!in_array($priority, ['High', 'Medium', 'Low'], true)) {
        json_response(false, 'Invalid priority selected.', [], 422);
    }
    if (!in_array($status, ['Pending', 'In Progress', 'Completed'], true)) {
        json_response(false, 'Invalid task status.', [], 422);
    }
    if (!validate_date($deadline)) {
        json_response(false, 'Invalid deadline date.', [], 422);
    }

    try {
        $pdo->beginTransaction();

        $tStmt = $pdo->prepare(
            'UPDATE tasks SET title = ?, description = ?, instructions = ?, priority = ?, deadline = ? WHERE id = ?'
        );
        $tStmt->execute([
            $title,
            $description,
            $instructions !== '' ? $instructions : null,
            $priority,
            $deadline,
            (int) $existing['task_id'],
        ]);

        $completedAt = $status === 'Completed'
            ? ($existing['completed_at'] ?: date('Y-m-d H:i:s'))
            : null;

        $aStmt = $pdo->prepare(
            'UPDATE task_assignments SET assignee_type = ?, employee_id = ?, team_leader_id = ?, status = ?, completed_at = ? WHERE id = ?'
        );
        $aStmt->execute([$assigneeType, $employeeId, $teamLeaderId, $status, $completedAt, $assignmentId]);

        if ($status !== $existing['status']) {
            $lStmt = $pdo->prepare(
                'INSERT INTO task_progress_logs (assignment_id, changed_by, old_status, new_status, remarks)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $lStmt->execute([
                $assignmentId,
                (int) $admin['id'],
                $existing['status'],
                $status,
                'Status updated by Admin.',
            ]);
        }

        log_activity(
            $pdo,
            (int) $admin['id'],
            $employeeId,
            'task_updated',
            "Updated task '{$title}'."
        );

        $pdo->commit();
        json_response(true, 'Task updated successfully.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Failed to update task.', [], 500);
    }
}

function handle_delete_task(PDO $pdo, array $admin): void
{
    $input = get_json_input();
    $assignmentId = (int) ($_GET['id'] ?? $input['assignment_id'] ?? $input['id'] ?? 0);

    if ($assignmentId <= 0) {
        json_response(false, 'Valid task assignment ID is required.', [], 422);
    }

    $stmt = $pdo->prepare(
        "SELECT ta.id, ta.task_id, ta.employee_id, t.title
         FROM task_assignments ta
         INNER JOIN tasks t ON t.id = ta.task_id
         WHERE ta.id = ? LIMIT 1"
    );
    $stmt->execute([$assignmentId]);
    $row = $stmt->fetch();

    if (!$row) {
        json_response(false, 'Task assignment not found.', [], 404);
    }

    try {
        $pdo->beginTransaction();

        $delAssign = $pdo->prepare('DELETE FROM task_assignments WHERE id = ?');
        $delAssign->execute([$assignmentId]);

        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM task_assignments WHERE task_id = ?');
        $cntStmt->execute([(int) $row['task_id']]);
        if ((int) $cntStmt->fetchColumn() === 0) {
            $delTask = $pdo->prepare('DELETE FROM tasks WHERE id = ?');
            $delTask->execute([(int) $row['task_id']]);
        }

        log_activity(
            $pdo,
            (int) $admin['id'],
            $row['employee_id'] ? (int) $row['employee_id'] : null,
            'task_deleted',
            "Deleted task '{$row['title']}'."
        );

        $pdo->commit();
        json_response(true, 'Task deleted successfully.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Failed to delete task.', [], 500);
    }
}
