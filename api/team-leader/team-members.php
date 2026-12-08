<?php
/**
 * GET /api/team-leader/team-members.php
 * Lists employees assigned strictly to the logged-in Team Leader.
 */

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(false, 'Method not allowed.', [], 405);
}

$leader = require_api_auth('team_leader');
$leaderId = (int) $leader['id'];
$pdo = get_db();

if (isset($_GET['all']) && $_GET['all'] === '1') {
    $stmt = $pdo->prepare(
        "SELECT e.id, e.employee_code, e.full_name, e.department, e.designation
         FROM employees e
         INNER JOIN users u ON u.id = e.user_id
         WHERE e.team_leader_id = ? AND u.is_active = 1 AND u.account_status = 'Active'
         ORDER BY e.full_name ASC"
    );
    $stmt->execute([$leaderId]);
    json_response(true, 'Team members loaded.', ['members' => $stmt->fetchAll()]);
}

$search = clean_string($_GET['search'] ?? '');
$department = clean_string($_GET['department'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = min(50, max(1, (int) ($_GET['limit'] ?? 10)));
$offset = ($page - 1) * $limit;
$today = date('Y-m-d');

$where = ['e.team_leader_id = ?', "u.account_status = 'Active'", 'u.is_active = 1'];
$params = [$leaderId];

if ($search !== '') {
    $where[] = '(e.employee_code LIKE ? OR e.full_name LIKE ? OR e.email LIKE ? OR e.designation LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

if ($department !== '') {
    $where[] = 'e.department = ?';
    $params[] = $department;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM employees e INNER JOIN users u ON u.id = e.user_id {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$listSql = "SELECT e.id, e.employee_code, e.full_name, e.email, e.phone, e.designation, e.department, e.joining_date,
                   u.is_active,
                   COALESCE(a.status, 'Absent') AS today_attendance,
                   (SELECT COUNT(*) FROM task_assignments ta WHERE ta.employee_id = e.id AND ta.status != 'Completed') AS active_tasks
            FROM employees e
            INNER JOIN users u ON u.id = e.user_id
            LEFT JOIN attendance a ON a.employee_id = e.id AND a.attendance_date = ?
            {$whereSql}
            ORDER BY e.full_name ASC
            LIMIT {$limit} OFFSET {$offset}";

$listStmt = $pdo->prepare($listSql);
$listStmt->execute(array_merge([$today], $params));
$members = $listStmt->fetchAll();

$deptStmt = $pdo->prepare('SELECT DISTINCT department FROM employees WHERE team_leader_id = ? ORDER BY department ASC');
$deptStmt->execute([$leaderId]);
$departments = $deptStmt->fetchAll(PDO::FETCH_COLUMN);

json_response(true, 'Team members retrieved.', [
    'members' => $members,
    'departments' => $departments,
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total' => $total,
        'total_pages' => max(1, (int) ceil($total / $limit)),
    ],
]);
