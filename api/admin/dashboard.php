<?php
/**
 * GET /api/admin/dashboard.php
 * Returns KPI statistics, chart datasets, and recent activities for Admin Dashboard.
 */

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(false, 'Method not allowed.', [], 405);
}

require_api_auth('admin');
$pdo = get_db();
$today = date('Y-m-d');

// 1. Active Employee & Team Leader counts + Pending Registration Requests
$totalEmployees = (int) $pdo->query(
    "SELECT COUNT(*) FROM employees e INNER JOIN users u ON u.id = e.user_id WHERE u.account_status = 'Active' AND u.is_active = 1"
)->fetchColumn();
$totalTeamLeaders = (int) $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'team_leader' AND account_status = 'Active' AND is_active = 1"
)->fetchColumn();
$pendingRequestsCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role IN ('employee', 'team_leader') AND account_status = 'Pending' AND approved_at IS NULL"
)->fetchColumn();

// 2. Today's attendance counts (for active employees)
$attStmt = $pdo->prepare(
    "SELECT
        SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) AS present_on_time,
        SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) AS late_today,
        COUNT(*) AS checked_in_total
     FROM attendance a
     INNER JOIN employees e ON e.id = a.employee_id
     INNER JOIN users u ON u.id = e.user_id
     WHERE a.attendance_date = ? AND u.account_status = 'Active' AND u.is_active = 1"
);
$attStmt->execute([$today]);
$attRow = $attStmt->fetch() ?: [];

$onTimeToday = (int) ($attRow['present_on_time'] ?? 0);
$lateToday = (int) ($attRow['late_today'] ?? 0);
$presentToday = $onTimeToday + $lateToday;
$absentToday = max(0, $totalEmployees - $presentToday);

// 3. Task assignment statistics
$taskStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_tasks,
        SUM(CASE WHEN ta.status = 'Pending' THEN 1 ELSE 0 END) AS pending_tasks,
        SUM(CASE WHEN ta.status = 'In Progress' THEN 1 ELSE 0 END) AS in_progress_tasks,
        SUM(CASE WHEN ta.status = 'Completed' THEN 1 ELSE 0 END) AS completed_tasks,
        SUM(CASE WHEN ta.status != 'Completed' AND t.deadline < ? THEN 1 ELSE 0 END) AS overdue_tasks
     FROM task_assignments ta
     INNER JOIN tasks t ON t.id = ta.task_id"
);
$taskStmt->execute([$today]);
$taskRow = $taskStmt->fetch() ?: [];

// 4. Task Priority breakdown
$prioStmt = $pdo->query(
    "SELECT t.priority, COUNT(*) AS total
     FROM task_assignments ta
     INNER JOIN tasks t ON t.id = ta.task_id
     GROUP BY t.priority"
);
$priorityCounts = ['High' => 0, 'Medium' => 0, 'Low' => 0];
foreach ($prioStmt->fetchAll() as $row) {
    $priorityCounts[$row['priority']] = (int) $row['total'];
}

// 5. Weekly attendance trend (last 7 days)
$weeklyAttendance = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $label = date('M j', strtotime($d));
    $dayStmt = $pdo->prepare(
        "SELECT
            SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present_cnt,
            SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) AS late_cnt
         FROM attendance WHERE attendance_date = ?"
    );
    $dayStmt->execute([$d]);
    $dayRow = $dayStmt->fetch() ?: [];
    $p = (int) ($dayRow['present_cnt'] ?? 0);
    $l = (int) ($dayRow['late_cnt'] ?? 0);
    $a = max(0, $totalEmployees - ($p + $l));
    $weeklyAttendance[] = [
        'date' => $d,
        'label' => $label,
        'present' => $p,
        'late' => $l,
        'absent' => $a,
    ];
}

// 6. Recent Employee Activities
$actStmt = $pdo->query(
    "SELECT al.id, al.action_type, al.description, al.created_at,
            u.full_name AS actor_name, e.employee_code
     FROM activity_logs al
     INNER JOIN users u ON u.id = al.user_id
     LEFT JOIN employees e ON e.id = al.employee_id
     ORDER BY al.created_at DESC, al.id DESC
     LIMIT 10"
);
$activities = $actStmt->fetchAll();

// 7. Recent Assigned Tasks
$recentTasksStmt = $pdo->query(
    "SELECT ta.id AS assignment_id, t.title, t.priority, t.deadline, ta.status, ta.assignee_type,
            COALESCE(e.full_name, u_tl.full_name) AS employee_name,
            COALESCE(e.employee_code, tl.leader_code) AS employee_code
     FROM task_assignments ta
     INNER JOIN tasks t ON t.id = ta.task_id
     LEFT JOIN employees e ON e.id = ta.employee_id
     LEFT JOIN users u_tl ON u_tl.id = ta.team_leader_id
     LEFT JOIN team_leaders tl ON tl.user_id = u_tl.id
     ORDER BY ta.assigned_at DESC, ta.id DESC
     LIMIT 5"
);
$recentTasks = $recentTasksStmt->fetchAll();

// 8. Pending Registration Requests
$regReqStmt = $pdo->query(
    "SELECT u.id AS user_id, u.full_name, u.email, u.phone, u.role, u.created_at,
            COALESCE(e.designation, tl.designation) AS designation,
            COALESCE(e.department, tl.department) AS department
     FROM users u
     LEFT JOIN employees e ON e.user_id = u.id
     LEFT JOIN team_leaders tl ON tl.user_id = u.id
     WHERE u.role IN ('employee', 'team_leader') AND u.account_status = 'Pending' AND u.approved_at IS NULL
     ORDER BY u.created_at ASC, u.id ASC
     LIMIT 8"
);
$registrationRequests = $regReqStmt->fetchAll();

json_response(true, 'Dashboard statistics loaded.', [
    'kpis' => [
        'total_employees' => $totalEmployees,
        'total_team_leaders' => $totalTeamLeaders,
        'pending_requests' => $pendingRequestsCount,
        'present_today' => $presentToday,
        'on_time_today' => $onTimeToday,
        'late_today' => $lateToday,
        'absent_today' => $absentToday,
        'total_tasks' => (int) ($taskRow['total_tasks'] ?? 0),
        'pending_tasks' => (int) ($taskRow['pending_tasks'] ?? 0),
        'in_progress_tasks' => (int) ($taskRow['in_progress_tasks'] ?? 0),
        'completed_tasks' => (int) ($taskRow['completed_tasks'] ?? 0),
        'overdue_tasks' => (int) ($taskRow['overdue_tasks'] ?? 0),
    ],
    'charts' => [
        'task_status' => [
            'Pending' => (int) ($taskRow['pending_tasks'] ?? 0),
            'In Progress' => (int) ($taskRow['in_progress_tasks'] ?? 0),
            'Completed' => (int) ($taskRow['completed_tasks'] ?? 0),
        ],
        'task_priority' => $priorityCounts,
        'weekly_attendance' => $weeklyAttendance,
    ],
    'recent_activities' => $activities,
    'recent_tasks' => $recentTasks,
    'registration_requests' => $registrationRequests,
]);
