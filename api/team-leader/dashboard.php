<?php
/**
 * GET /api/team-leader/dashboard.php
 * Returns Team Leader dashboard KPIs, team attendance stats, task counts, and recent team activities.
 */

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(false, 'Method not allowed.', [], 405);
}

$leader = require_api_auth('team_leader');
$leaderId = (int) $leader['id'];
$pdo = get_db();
$today = date('Y-m-d');

// 1. Total Assigned Team Members (Active)
$memStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM employees e INNER JOIN users u ON u.id = e.user_id
     WHERE e.team_leader_id = ? AND u.account_status = 'Active' AND u.is_active = 1"
);
$memStmt->execute([$leaderId]);
$totalTeamMembers = (int) $memStmt->fetchColumn();

// 2. Today's Team Attendance
$attStmt = $pdo->prepare(
    "SELECT
        SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) AS present_on_time,
        SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) AS late_today
     FROM attendance a
     INNER JOIN employees e ON e.id = a.employee_id
     INNER JOIN users u ON u.id = e.user_id
     WHERE e.team_leader_id = ? AND a.attendance_date = ? AND u.account_status = 'Active' AND u.is_active = 1"
);
$attStmt->execute([$leaderId, $today]);
$attRow = $attStmt->fetch() ?: [];

$onTimeToday = (int) ($attRow['present_on_time'] ?? 0);
$lateToday = (int) ($attRow['late_today'] ?? 0);
$presentToday = $onTimeToday + $lateToday;
$absentToday = max(0, $totalTeamMembers - $presentToday);

// 3. Team Task Statistics (tasks assigned to team members + tasks assigned to the Team Leader)
$taskStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_tasks,
        SUM(CASE WHEN ta.status = 'Pending' THEN 1 ELSE 0 END) AS pending_tasks,
        SUM(CASE WHEN ta.status = 'In Progress' THEN 1 ELSE 0 END) AS in_progress_tasks,
        SUM(CASE WHEN ta.status = 'Completed' THEN 1 ELSE 0 END) AS completed_tasks,
        SUM(CASE WHEN ta.status != 'Completed' AND t.deadline < ? THEN 1 ELSE 0 END) AS overdue_tasks
     FROM task_assignments ta
     INNER JOIN tasks t ON t.id = ta.task_id
     LEFT JOIN employees e ON e.id = ta.employee_id
     WHERE e.team_leader_id = ? OR ta.team_leader_id = ?"
);
$taskStmt->execute([$today, $leaderId, $leaderId]);
$taskRow = $taskStmt->fetch() ?: [];

// 4. Recent Team Task & Attendance Activities
$actStmt = $pdo->prepare(
    "SELECT al.id, al.action_type, al.description, al.created_at, u.full_name AS actor_name
     FROM activity_logs al
     INNER JOIN users u ON u.id = al.user_id
     LEFT JOIN employees e ON e.id = al.employee_id
     WHERE e.team_leader_id = ? OR al.user_id = ?
     ORDER BY al.created_at DESC, al.id DESC
     LIMIT 10"
);
$actStmt->execute([$leaderId, $leaderId]);
$activities = $actStmt->fetchAll();

// 5. Recent Team Tasks
$recentStmt = $pdo->prepare(
    "SELECT ta.id AS assignment_id, ta.assignee_type, t.title, t.priority, t.deadline, ta.status,
            COALESCE(e.full_name, u_tl.full_name) AS assignee_name,
            CASE WHEN ta.status != 'Completed' AND t.deadline < ? THEN 1 ELSE 0 END AS is_overdue
     FROM task_assignments ta
     INNER JOIN tasks t ON t.id = ta.task_id
     LEFT JOIN employees e ON e.id = ta.employee_id
     LEFT JOIN users u_tl ON u_tl.id = ta.team_leader_id
     WHERE e.team_leader_id = ? OR ta.team_leader_id = ?
     ORDER BY FIELD(ta.status, 'In Progress', 'Pending', 'Completed'), t.deadline ASC, ta.id DESC
     LIMIT 6"
);
$recentStmt->execute([$today, $leaderId, $leaderId]);
$recentTasks = $recentStmt->fetchAll();

json_response(true, 'Team Leader dashboard loaded.', [
    'kpis' => [
        'total_team_members' => $totalTeamMembers,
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
    'recent_activities' => $activities,
    'recent_tasks' => $recentTasks,
]);
