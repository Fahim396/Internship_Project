<?php
/**
 * /api/employee/tasks.php
 * GET: List assigned tasks or fetch single task details for the logged-in employee.
 * PUT: Update task status (Pending, In Progress, Completed) and progress note.
 */

require_once __DIR__ . '/../../includes/auth.php';

$user = require_api_auth('employee');
require_api_csrf();

$employeeId = (int) ($user['employee_id'] ?? 0);
if ($employeeId <= 0) {
    json_response(false, 'Employee profile not found.', [], 404);
}

$pdo = get_db();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$today = date('Y-m-d');

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $assignmentId = (int) $_GET['id'];
        $stmt = $pdo->prepare(
            "SELECT ta.id AS assignment_id, ta.task_id, ta.assigned_at, ta.status,
                    ta.progress_note, ta.completed_at, ta.reviewed_at, ta.review_note,
                    t.title, t.description, t.instructions, t.priority, t.deadline, t.created_at,
                    u_by.full_name AS assigned_by_name,
                    u_rev.full_name AS reviewed_by_name,
                    CASE WHEN ta.status != 'Completed' AND t.deadline < ? THEN 1 ELSE 0 END AS is_overdue
             FROM task_assignments ta
             INNER JOIN tasks t ON t.id = ta.task_id
             INNER JOIN users u_by ON u_by.id = ta.assigned_by
             LEFT JOIN users u_rev ON u_rev.id = ta.reviewed_by
             WHERE ta.id = ? AND ta.employee_id = ? LIMIT 1"
        );
        $stmt->execute([$today, $assignmentId, $employeeId]);
        $task = $stmt->fetch();

        if (!$task) {
            json_response(false, 'Task not found or not assigned to you.', [], 404);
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
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(50, max(1, (int) ($_GET['limit'] ?? 10)));
    $offset = ($page - 1) * $limit;

    $where = ['ta.employee_id = ?'];
    $params = [$employeeId];

    if ($search !== '') {
        $where[] = '(t.title LIKE ? OR t.description LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like);
    }
    if (in_array($status, ['Pending', 'In Progress', 'Completed'], true)) {
        $where[] = 'ta.status = ?';
        $params[] = $status;
    }
    if (in_array($priority, ['High', 'Medium', 'Low'], true)) {
        $where[] = 't.priority = ?';
        $params[] = $priority;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $countStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM task_assignments ta INNER JOIN tasks t ON t.id = ta.task_id {$whereSql}"
    );
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $listSql = "SELECT ta.id AS assignment_id, ta.task_id, ta.assigned_at, ta.status,
                       ta.progress_note, ta.completed_at, ta.reviewed_at,
                       t.title, t.description, t.instructions, t.priority, t.deadline,
                       u_by.full_name AS assigned_by_name,
                       CASE WHEN ta.status != 'Completed' AND t.deadline < ? THEN 1 ELSE 0 END AS is_overdue
                FROM task_assignments ta
                INNER JOIN tasks t ON t.id = ta.task_id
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

    json_response(true, 'My tasks loaded.', [
        'tasks' => $tasks,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => max(1, (int) ceil($total / $limit)),
        ],
    ]);
}

if ($method === 'PUT') {
    $input = get_json_input();
    $assignmentId = (int) ($input['assignment_id'] ?? $input['id'] ?? 0);
    $newStatus = clean_string($input['status'] ?? '');
    $progressNote = clean_string($input['progress_note'] ?? '');

    if ($assignmentId <= 0) {
        json_response(false, 'Please select a valid task.', [], 422);
    }

    if (!in_array($newStatus, ['Pending', 'In Progress', 'Completed'], true)) {
        json_response(false, 'Status must be Pending, In Progress, or Completed.', [], 422);
    }

    $stmt = $pdo->prepare(
        "SELECT ta.*, t.title
         FROM task_assignments ta
         INNER JOIN tasks t ON t.id = ta.task_id
         WHERE ta.id = ? AND ta.employee_id = ? LIMIT 1"
    );
    $stmt->execute([$assignmentId, $employeeId]);
    $existing = $stmt->fetch();

    if (!$existing) {
        json_response(false, 'Task not found or not assigned to you.', [], 404);
    }

    try {
        $pdo->beginTransaction();

        $completedAt = ($newStatus === 'Completed') ? date('Y-m-d H:i:s') : null;

        $upd = $pdo->prepare(
            'UPDATE task_assignments
             SET status = ?, progress_note = ?, completed_at = ?
             WHERE id = ? AND employee_id = ?'
        );
        $upd->execute([
            $newStatus,
            $progressNote !== '' ? $progressNote : $existing['progress_note'],
            $completedAt,
            $assignmentId,
            $employeeId,
        ]);

        $logStmt = $pdo->prepare(
            'INSERT INTO task_progress_logs (assignment_id, changed_by, old_status, new_status, remarks)
             VALUES (?, ?, ?, ?, ?)'
        );
        $logStmt->execute([
            $assignmentId,
            (int) $user['id'],
            $existing['status'],
            $newStatus,
            $progressNote !== '' ? $progressNote : "Updated status to {$newStatus}.",
        ]);

        log_activity(
            $pdo,
            (int) $user['id'],
            $employeeId,
            'task_status_updated',
            "{$user['full_name']} marked '{$existing['title']}' as {$newStatus}."
        );

        $pdo->commit();

        json_response(true, "Task status updated to {$newStatus}.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Failed to update task status.', [], 500);
    }
}

json_response(false, 'Method not allowed.', [], 405);
