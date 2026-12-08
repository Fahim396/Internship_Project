<?php
/**
 * GET /api/employee/dashboard.php
 * Returns personal info, today's attendance status, task KPIs, and recent assigned tasks.
 */

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(false, 'Method not allowed.', [], 405);
}

$user = require_api_auth('employee');
$employeeId = (int) ($user['employee_id'] ?? 0);
if ($employeeId <= 0) {
    json_response(false, 'Employee profile is missing. Please contact administrator.', [], 404);
}

$pdo = get_db();
$today = date('Y-m-d');

// Today's attendance
$attStmt = $pdo->prepare(
    'SELECT id, attendance_date, check_in_time, check_out_time, status
     FROM attendance
     WHERE employee_id = ? AND attendance_date = ? LIMIT 1'
);
$attStmt->execute([$employeeId, $today]);
$todayAttendance = $attStmt->fetch() ?: [
    'attendance_date' => $today,
    'check_in_time' => null,
    'check_out_time' => null,
    'status' => 'Not Checked In',
];

// Task KPIs
$taskStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_tasks,
        SUM(CASE WHEN ta.status = 'Pending' THEN 1 ELSE 0 END) AS pending_tasks,
        SUM(CASE WHEN ta.status = 'In Progress' THEN 1 ELSE 0 END) AS in_progress_tasks,
        SUM(CASE WHEN ta.status = 'Completed' THEN 1 ELSE 0 END) AS completed_tasks
     FROM task_assignments ta
     WHERE ta.employee_id = ?"
);
$taskStmt->execute([$employeeId]);
$taskStats = $taskStmt->fetch() ?: [];

// Recent assigned tasks
$recentStmt = $pdo->prepare(
    "SELECT ta.id AS assignment_id, t.title, t.priority, t.deadline, ta.status, ta.assigned_at,
            CASE WHEN ta.status != 'Completed' AND t.deadline < ? THEN 1 ELSE 0 END AS is_overdue
     FROM task_assignments ta
     INNER JOIN tasks t ON t.id = ta.task_id
     WHERE ta.employee_id = ?
     ORDER BY FIELD(ta.status, 'In Progress', 'Pending', 'Completed'), t.deadline ASC
     LIMIT 5"
);
$recentStmt->execute([$today, $employeeId]);
$recentTasks = $recentStmt->fetchAll();

json_response(true, 'Employee dashboard loaded.', [
    'profile' => [
        'employee_code' => $user['employee_code'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'phone' => $user['phone'],
        'designation' => $user['designation'],
        'department' => $user['department'],
        'joining_date' => $user['joining_date'],
    ],
    'today_attendance' => $todayAttendance,
    'task_stats' => [
        'total_tasks' => (int) ($taskStats['total_tasks'] ?? 0),
        'pending_tasks' => (int) ($taskStats['pending_tasks'] ?? 0),
        'in_progress_tasks' => (int) ($taskStats['in_progress_tasks'] ?? 0),
        'completed_tasks' => (int) ($taskStats['completed_tasks'] ?? 0),
    ],
    'recent_tasks' => $recentTasks,
]);
