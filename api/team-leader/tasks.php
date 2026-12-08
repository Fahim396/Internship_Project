<?php
/**
 * /api/team-leader/tasks.php
 * GET: View team tasks & tasks assigned to this Team Leader (strictly scoped).
 * POST: Assign a new task strictly to a member of this Team Leader's team.
 * PUT: Review completed team tasks or update task progress/status when permitted.
 */

require_once __DIR__ . '/../../includes/auth.php';

$leader = require_api_auth('team_leader');
require_api_csrf();

$leaderId = (int) $leader['id'];
$pdo = get_db();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

switch ($method) {
    case 'GET':
        handle_tl_get_tasks($pdo, $leaderId);
        break;
    case 'POST':
        handle_tl_assign_task($pdo, $leader);
        break;
    case 'PUT':
        handle_tl_update_or_review_task($pdo, $leader);
        break;
    default:
        json_response(false, 'Method not allowed.', [], 405);
}

function handle_tl_get_tasks(PDO $pdo, int $leaderId): void
{
    if (isset($_GET['id'])) {
        $assignmentId = (int) $_GET['id'];
        $stmt = $pdo->prepare(
            "SELECT ta.id AS assignment_id, ta.task_id, ta.assignee_type, ta.employee_id, ta.team_leader_id,
                    ta.assigned_at, ta.status, ta.progress_note, ta.completed_at, ta.reviewed_by, ta.reviewed_at, ta.review_note,
                    t.title, t.description, t.instructions, t.priority, t.deadline, t.created_at,
                    COALESCE(e.employee_code, tl.leader_code) AS assignee_code,
                    COALESCE(e.full_name, u_tl.full_name) AS assignee_name,
                    COALESCE(e.department, tl.department) AS department,
                    e.team_leader_id AS owner_leader_id,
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

        $belongsToLeader = ((int) ($task['team_leader_id'] ?? 0) === $leaderId)
            || ((int) ($task['owner_leader_id'] ?? 0) === $leaderId);
        if (!$belongsToLeader) {
            json_response(false, 'Access denied: This task does not belong to your team.', [], 403);
        }

        $logStmt = $pdo->prepare(
            "SELECT tpl.*, u.full_name AS changed_by_name
             FROM task_progress_logs tpl
             LEFT JOIN users u ON u.id = tpl.changed_by
             WHERE tpl.assignment_id = ?
             ORDER BY tpl.created_at DESC, tpl.id DESC"
        );
        $logStmt->execute([$assignmentId]);

        json_response(true, 'Task details loaded.', [
            'task' => $task,
            'progress_logs' => $logStmt->fetchAll(),
        ]);
    }

    $search = clean_string($_GET['search'] ?? '');
    $status = clean_string($_GET['status'] ?? '');
    $priority = clean_string($_GET['priority'] ?? '');
    $scope = clean_string($_GET['scope'] ?? 'all'); // all, team, mine
    $employeeId = (int) ($_GET['employee_id'] ?? 0);
    $overdueOnly = ($_GET['overdue'] ?? '') === '1';
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(50, max(1, (int) ($_GET['limit'] ?? 10)));
    $offset = ($page - 1) * $limit;
    $today = date('Y-m-d');

    if ($scope === 'team') {
        $where = ['e.team_leader_id = ?'];
        $params = [$leaderId];
    } elseif ($scope === 'mine') {
        $where = ['ta.team_leader_id = ?'];
        $params = [$leaderId];
    } else {
        $where = ['(e.team_leader_id = ? OR ta.team_leader_id = ?)'];
        $params = [$leaderId, $leaderId];
    }

    if ($search !== '') {
        $where[] = '(t.title LIKE ? OR t.description LIKE ? OR COALESCE(e.full_name, u_tl.full_name) LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like);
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

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $countSql = "SELECT COUNT(*)
                 FROM task_assignments ta
                 INNER JOIN tasks t ON t.id = ta.task_id
                 LEFT JOIN employees e ON e.id = ta.employee_id
                 LEFT JOIN users u_tl ON u_tl.id = ta.team_leader_id
                 {$whereSql}";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $listSql = "SELECT ta.id AS assignment_id, ta.task_id, ta.assignee_type, ta.employee_id, ta.team_leader_id,
                       ta.assigned_at, ta.status, ta.progress_note, ta.completed_at, ta.reviewed_at, ta.review_note,
                       t.title, t.description, t.instructions, t.priority, t.deadline,
                       COALESCE(e.employee_code, tl.leader_code) AS assignee_code,
                       COALESCE(e.full_name, u_tl.full_name) AS assignee_name,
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

    $listStmt = $pdo->prepare($listSql);
    $listStmt->execute(array_merge([$today], $params));
    $tasks = $listStmt->fetchAll();

    $sumStmt = $pdo->prepare(
        "SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN ta.status = 'Pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN ta.status = 'In Progress' THEN 1 ELSE 0 END) AS in_progress,
            SUM(CASE WHEN ta.status = 'Completed' THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN ta.status != 'Completed' AND t.deadline < ? THEN 1 ELSE 0 END) AS overdue
         FROM task_assignments ta
         INNER JOIN tasks t ON t.id = ta.task_id
         LEFT JOIN employees e ON e.id = ta.employee_id
         WHERE e.team_leader_id = ? OR ta.team_leader_id = ?"
    );
    $sumStmt->execute([$today, $leaderId, $leaderId]);
    $summary = $sumStmt->fetch() ?: [];

    json_response(true, 'Team tasks loaded.', [
        'tasks' => $tasks,
        'summary' => [
            'total' => (int) ($summary['total'] ?? 0),
            'pending' => (int) ($summary['pending'] ?? 0),
            'in_progress' => (int) ($summary['in_progress'] ?? 0),
            'completed' => (int) ($summary['completed'] ?? 0),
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

function handle_tl_assign_task(PDO $pdo, array $leader): void
{
    $leaderId = (int) $leader['id'];
    $input = get_json_input();

    $title = clean_string($input['title'] ?? '');
    $description = clean_string($input['description'] ?? '');
    $instructions = clean_string($input['instructions'] ?? '');
    $priority = clean_string($input['priority'] ?? 'Medium');
    $deadline = clean_string($input['deadline'] ?? '');
    $employeeId = (int) ($input['employee_id'] ?? 0);

    if ($title === '' || $description === '' || $deadline === '' || $employeeId <= 0) {
        json_response(false, 'Task title, description, deadline, and team member are required.', [], 422);
    }
    if (!in_array($priority, ['High', 'Medium', 'Low'], true)) {
        json_response(false, 'Task priority must be High, Medium, or Low.', [], 422);
    }
    if (!validate_date($deadline)) {
        json_response(false, 'Please provide a valid deadline date (YYYY-MM-DD).', [], 422);
    }

    // Prevent assigning tasks outside the Team Leader's assigned team
    $empStmt = $pdo->prepare('SELECT id, full_name, employee_code, team_leader_id FROM employees WHERE id = ? LIMIT 1');
    $empStmt->execute([$employeeId]);
    $employee = $empStmt->fetch();

    if (!$employee) {
        json_response(false, 'Selected employee was not found.', [], 404);
    }
    if ((int) $employee['team_leader_id'] !== $leaderId) {
        json_response(
            false,
            'Access denied: You can only assign tasks to employees within your assigned team.',
            [],
            403
        );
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
            $leaderId,
        ]);
        $taskId = (int) $pdo->lastInsertId();

        $assignStmt = $pdo->prepare(
            "INSERT INTO task_assignments (task_id, assignee_type, employee_id, team_leader_id, assigned_by, status)
             VALUES (?, 'employee', ?, NULL, ?, 'Pending')"
        );
        $assignStmt->execute([$taskId, $employeeId, $leaderId]);
        $assignmentId = (int) $pdo->lastInsertId();

        $logStmt = $pdo->prepare(
            "INSERT INTO task_progress_logs (assignment_id, changed_by, old_status, new_status, remarks)
             VALUES (?, ?, NULL, 'Pending', ?)"
        );
        $logStmt->execute([$assignmentId, $leaderId, "Task assigned by Team Leader {$leader['full_name']}."]);

        log_activity(
            $pdo,
            $leaderId,
            $employeeId,
            'task_assigned',
            "Team Leader {$leader['full_name']} assigned '{$title}' ({$priority}) to {$employee['full_name']}."
        );

        $pdo->commit();

        json_response(true, "Task '{$title}' assigned to {$employee['full_name']} successfully.", [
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

function handle_tl_update_or_review_task(PDO $pdo, array $leader): void
{
    $leaderId = (int) $leader['id'];
    $input = get_json_input();
    $action = clean_string($input['action'] ?? 'update_status');
    $assignmentId = (int) ($input['assignment_id'] ?? $input['id'] ?? 0);

    if ($assignmentId <= 0) {
        json_response(false, 'Valid task assignment ID is required.', [], 422);
    }

    $stmt = $pdo->prepare(
        "SELECT ta.*, t.title, COALESCE(e.full_name, u_tl.full_name) AS assignee_name, e.team_leader_id AS owner_leader_id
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

    $isTeamMemberTask = ((int) ($existing['owner_leader_id'] ?? 0) === $leaderId);
    $isOwnLeaderTask = ((int) ($existing['team_leader_id'] ?? 0) === $leaderId);

    if (!$isTeamMemberTask && !$isOwnLeaderTask) {
        json_response(false, 'Access denied: You cannot modify tasks outside your team.', [], 403);
    }

    if ($action === 'review') {
        if (!$isTeamMemberTask) {
            json_response(false, 'You can only review completed tasks of your team members.', [], 403);
        }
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
                $leaderId,
                $reviewNote !== '' ? $reviewNote : "Reviewed by Team Leader {$leader['full_name']}.",
                $assignmentId,
            ]);

            log_activity(
                $pdo,
                $leaderId,
                $existing['employee_id'] ? (int) $existing['employee_id'] : null,
                'task_reviewed',
                "Team Leader {$leader['full_name']} reviewed '{$existing['title']}' for {$existing['assignee_name']}."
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

    // Update task progress/status (allowed on Team Leader's own tasks OR tasks assigned by this Team Leader / team tasks)
    $newStatus = clean_string($input['status'] ?? '');
    $progressNote = clean_string($input['progress_note'] ?? '');

    if (!in_array($newStatus, ['Pending', 'In Progress', 'Completed'], true)) {
        json_response(false, 'Status must be Pending, In Progress, or Completed.', [], 422);
    }

    try {
        $pdo->beginTransaction();

        $completedAt = ($newStatus === 'Completed')
            ? ($existing['completed_at'] ?: date('Y-m-d H:i:s'))
            : null;

        $upd = $pdo->prepare(
            'UPDATE task_assignments SET status = ?, progress_note = ?, completed_at = ? WHERE id = ?'
        );
        $upd->execute([
            $newStatus,
            $progressNote !== '' ? $progressNote : $existing['progress_note'],
            $completedAt,
            $assignmentId,
        ]);

        $logStmt = $pdo->prepare(
            'INSERT INTO task_progress_logs (assignment_id, changed_by, old_status, new_status, remarks)
             VALUES (?, ?, ?, ?, ?)'
        );
        $logStmt->execute([
            $assignmentId,
            $leaderId,
            $existing['status'],
            $newStatus,
            $progressNote !== '' ? $progressNote : "Updated to {$newStatus} by Team Leader.",
        ]);

        log_activity(
            $pdo,
            $leaderId,
            $existing['employee_id'] ? (int) $existing['employee_id'] : null,
            'task_status_updated',
            "Team Leader {$leader['full_name']} updated '{$existing['title']}' to {$newStatus}."
        );

        $pdo->commit();
        json_response(true, "Task status updated to {$newStatus}.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Failed to update task progress.', [], 500);
    }
}
