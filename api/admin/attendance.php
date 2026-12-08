<?php
/**
 * GET /api/admin/attendance.php
 * View daily attendance records (including Absent calculation) and individual employee history.
 */

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(false, 'Method not allowed.', [], 405);
}

require_api_auth('admin');
$pdo = get_db();

$mode = clean_string($_GET['mode'] ?? 'daily');
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = min(50, max(1, (int) ($_GET['limit'] ?? 10)));
$offset = ($page - 1) * $limit;

if ($mode === 'history') {
    $employeeId = (int) ($_GET['employee_id'] ?? 0);
    if ($employeeId <= 0) {
        json_response(false, 'Please select an employee to view attendance history.', [], 422);
    }

    $empStmt = $pdo->prepare('SELECT id, employee_code, full_name, designation, department, joining_date FROM employees WHERE id = ? LIMIT 1');
    $empStmt->execute([$employeeId]);
    $employee = $empStmt->fetch();
    if (!$employee) {
        json_response(false, 'Employee not found.', [], 404);
    }

    $fromDate = clean_string($_GET['from_date'] ?? '');
    $toDate = clean_string($_GET['to_date'] ?? '');
    $status = clean_string($_GET['status'] ?? '');

    $where = ['employee_id = ?'];
    $params = [$employeeId];

    if ($fromDate !== '' && validate_date($fromDate)) {
        $where[] = 'attendance_date >= ?';
        $params[] = $fromDate;
    }
    if ($toDate !== '' && validate_date($toDate)) {
        $where[] = 'attendance_date <= ?';
        $params[] = $toDate;
    }
    if (in_array($status, ['Present', 'Late', 'Absent'], true)) {
        $where[] = 'status = ?';
        $params[] = $status;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM attendance {$whereSql}");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $recStmt = $pdo->prepare(
        "SELECT id, attendance_date, check_in_time, check_out_time, status
         FROM attendance
         {$whereSql}
         ORDER BY attendance_date DESC
         LIMIT {$limit} OFFSET {$offset}"
    );
    $recStmt->execute($params);
    $records = $recStmt->fetchAll();

    $sumStmt = $pdo->prepare(
        "SELECT
            COUNT(*) AS total_days,
            SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present_days,
            SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) AS late_days,
            SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS absent_days
         FROM attendance
         WHERE employee_id = ?"
    );
    $sumStmt->execute([$employeeId]);
    $summary = $sumStmt->fetch() ?: [];

    json_response(true, 'Employee attendance history loaded.', [
        'employee' => $employee,
        'records' => $records,
        'summary' => [
            'total_days' => (int) ($summary['total_days'] ?? 0),
            'present_days' => (int) ($summary['present_days'] ?? 0),
            'late_days' => (int) ($summary['late_days'] ?? 0),
            'absent_days' => (int) ($summary['absent_days'] ?? 0),
        ],
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => max(1, (int) ceil($total / $limit)),
        ],
    ]);
}

// Daily Attendance Mode
$date = clean_string($_GET['date'] ?? date('Y-m-d'));
if (!validate_date($date)) {
    $date = date('Y-m-d');
}

$search = clean_string($_GET['search'] ?? '');
$department = clean_string($_GET['department'] ?? '');
$statusFilter = clean_string($_GET['status'] ?? '');

$where = ["u.account_status = 'Active'", 'u.is_active = 1'];
$params = [$date];

if ($search !== '') {
    $where[] = '(e.employee_code LIKE ? OR e.full_name LIKE ? OR e.department LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($department !== '') {
    $where[] = 'e.department = ?';
    $params[] = $department;
}
if (in_array($statusFilter, ['Present', 'Late', 'Absent'], true)) {
    $where[] = "COALESCE(a.status, 'Absent') = ?";
    $params[] = $statusFilter;
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$countSql = "SELECT COUNT(*)
             FROM employees e
             INNER JOIN users u ON u.id = e.user_id
             LEFT JOIN attendance a ON a.employee_id = e.id AND a.attendance_date = ?
             {$whereSql}";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$listSql = "SELECT e.id AS employee_id, e.employee_code, e.full_name, e.department, e.designation,
                   a.id AS attendance_id, ? AS attendance_date, a.check_in_time, a.check_out_time,
                   COALESCE(a.status, 'Absent') AS status
            FROM employees e
            INNER JOIN users u ON u.id = e.user_id
            LEFT JOIN attendance a ON a.employee_id = e.id AND a.attendance_date = ?
            {$whereSql}
            ORDER BY
                CASE COALESCE(a.status, 'Absent')
                    WHEN 'Present' THEN 1
                    WHEN 'Late' THEN 2
                    ELSE 3
                END,
                e.full_name ASC
            LIMIT {$limit} OFFSET {$offset}";

$listParams = array_merge([$date], $params);
$listStmt = $pdo->prepare($listSql);
$listStmt->execute($listParams);
$records = $listStmt->fetchAll();

// Summary for selected date (across all employees)
$sumStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_employees,
        SUM(CASE WHEN COALESCE(a.status, 'Absent') = 'Present' THEN 1 ELSE 0 END) AS present_count,
        SUM(CASE WHEN COALESCE(a.status, 'Absent') = 'Late' THEN 1 ELSE 0 END) AS late_count,
        SUM(CASE WHEN COALESCE(a.status, 'Absent') = 'Absent' THEN 1 ELSE 0 END) AS absent_count
     FROM employees e
     INNER JOIN users u ON u.id = e.user_id
     LEFT JOIN attendance a ON a.employee_id = e.id AND a.attendance_date = ?
     WHERE u.account_status = 'Active' AND u.is_active = 1"
);
$sumStmt->execute([$date]);
$summary = $sumStmt->fetch() ?: [];

$deptStmt = $pdo->query('SELECT DISTINCT department FROM employees ORDER BY department ASC');
$departments = $deptStmt->fetchAll(PDO::FETCH_COLUMN);

json_response(true, 'Daily attendance records loaded.', [
    'date' => $date,
    'records' => $records,
    'departments' => $departments,
    'summary' => [
        'total_employees' => (int) ($summary['total_employees'] ?? 0),
        'present_count' => (int) ($summary['present_count'] ?? 0),
        'late_count' => (int) ($summary['late_count'] ?? 0),
        'absent_count' => (int) ($summary['absent_count'] ?? 0),
    ],
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total' => $total,
        'total_pages' => max(1, (int) ceil($total / $limit)),
    ],
]);
