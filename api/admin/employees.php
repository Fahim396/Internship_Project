<?php
/**
 * /api/admin/employees.php
 * CRUD REST API for Employee Management (Admin only).
 */

require_once __DIR__ . '/../../includes/auth.php';

$admin = require_api_auth('admin');
require_api_csrf();

$pdo = get_db();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

switch ($method) {
    case 'GET':
        handle_get_employees($pdo);
        break;
    case 'POST':
        handle_create_employee($pdo, $admin);
        break;
    case 'PUT':
        handle_update_employee($pdo, $admin);
        break;
    case 'DELETE':
        handle_delete_employee($pdo, $admin);
        break;
    default:
        json_response(false, 'Method not allowed.', [], 405);
}

function handle_get_employees(PDO $pdo): void
{
    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $stmt = $pdo->prepare(
            "SELECT e.*, u.is_active, u.account_status, tl.full_name AS team_leader_name
             FROM employees e
             INNER JOIN users u ON u.id = e.user_id
             LEFT JOIN users tl ON tl.id = e.team_leader_id
             WHERE e.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $employee = $stmt->fetch();
        if (!$employee) {
            json_response(false, 'Employee record not found.', [], 404);
        }
        json_response(true, 'Employee details loaded.', ['employee' => $employee]);
    }

    if (isset($_GET['all']) && $_GET['all'] === '1') {
        $stmt = $pdo->query(
            "SELECT e.id, e.employee_code, e.full_name, e.department, e.designation
             FROM employees e
             INNER JOIN users u ON u.id = e.user_id
             WHERE u.is_active = 1 AND u.account_status = 'Active'
             ORDER BY e.full_name ASC"
        );
        json_response(true, 'Employees loaded.', ['employees' => $stmt->fetchAll()]);
    }

    $search = clean_string($_GET['search'] ?? '');
    $department = clean_string($_GET['department'] ?? '');
    $teamLeaderFilter = clean_string($_GET['team_leader_id'] ?? '');
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(50, max(1, (int) ($_GET['limit'] ?? 10)));
    $offset = ($page - 1) * $limit;

    $where = [];
    $params = [];

    if ($search !== '') {
        $where[] = '(e.employee_code LIKE ? OR e.full_name LIKE ? OR e.email LIKE ? OR e.designation LIKE ? OR e.phone LIKE ? OR tl.full_name LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like, $like, $like);
    }

    if ($department !== '') {
        $where[] = 'e.department = ?';
        $params[] = $department;
    }

    if ($teamLeaderFilter === 'unassigned') {
        $where[] = 'e.team_leader_id IS NULL';
    } elseif ($teamLeaderFilter !== '' && (int) $teamLeaderFilter > 0) {
        $where[] = 'e.team_leader_id = ?';
        $params[] = (int) $teamLeaderFilter;
    }

    $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $countStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM employees e
         INNER JOIN users u ON u.id = e.user_id
         LEFT JOIN users tl ON tl.id = e.team_leader_id
         {$whereSql}"
    );
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $listSql = "SELECT e.*, u.is_active, u.account_status, tl.full_name AS team_leader_name
                FROM employees e
                INNER JOIN users u ON u.id = e.user_id
                LEFT JOIN users tl ON tl.id = e.team_leader_id
                {$whereSql}
                ORDER BY e.created_at DESC, e.id DESC
                LIMIT {$limit} OFFSET {$offset}";
    $listStmt = $pdo->prepare($listSql);
    $listStmt->execute($params);
    $employees = $listStmt->fetchAll();

    $deptStmt = $pdo->query('SELECT DISTINCT department FROM employees ORDER BY department ASC');
    $departments = $deptStmt->fetchAll(PDO::FETCH_COLUMN);

    json_response(true, 'Employees retrieved successfully.', [
        'employees' => $employees,
        'departments' => $departments,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => max(1, (int) ceil($total / $limit)),
        ],
    ]);
}

function handle_create_employee(PDO $pdo, array $admin): void
{
    $input = get_json_input();

    $employeeCode = strtoupper(clean_string($input['employee_code'] ?? ''));
    $fullName = clean_string($input['full_name'] ?? '');
    $email = strtolower(clean_string($input['email'] ?? ''));
    $phone = clean_string($input['phone'] ?? '');
    $designation = clean_string($input['designation'] ?? '');
    $department = clean_string($input['department'] ?? '');
    $joiningDate = clean_string($input['joining_date'] ?? '');
    $password = (string) ($input['password'] ?? '');
    $teamLeaderId = !empty($input['team_leader_id']) ? (int) $input['team_leader_id'] : null;

    if ($employeeCode === '' || $fullName === '' || $email === '' || $phone === '' || $designation === '' || $department === '' || $joiningDate === '') {
        json_response(false, 'All employee fields are required.', [], 422);
    }

    if (!preg_match('/^[A-Z0-9\-_]{3,30}$/', $employeeCode)) {
        json_response(false, 'Employee ID must be 3-30 characters (letters, numbers, hyphens, underscores).', [], 422);
    }

    if (!validate_email($email)) {
        json_response(false, 'Please provide a valid email address.', [], 422);
    }

    if (!validate_phone($phone)) {
        json_response(false, 'Please provide a valid phone number.', [], 422);
    }

    if (!validate_date($joiningDate)) {
        json_response(false, 'Please provide a valid joining date (YYYY-MM-DD).', [], 422);
    }

    if (strlen($password) < 6) {
        json_response(false, 'Initial password must be at least 6 characters long.', [], 422);
    }

    if ($teamLeaderId !== null) {
        $tlCheck = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'team_leader' LIMIT 1");
        $tlCheck->execute([$teamLeaderId]);
        if (!$tlCheck->fetch()) {
            json_response(false, 'Selected Team Leader was not found.', [], 422);
        }
    }

    // Check duplicates
    $dupCode = $pdo->prepare('SELECT id FROM employees WHERE employee_code = ? LIMIT 1');
    $dupCode->execute([$employeeCode]);
    if ($dupCode->fetch()) {
        json_response(false, "Employee ID '{$employeeCode}' is already in use.", [], 409);
    }

    $dupEmail = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $dupEmail->execute([$email]);
    if ($dupEmail->fetch()) {
        json_response(false, "Email '{$email}' is already registered.", [], 409);
    }

    try {
        $pdo->beginTransaction();

        $userStmt = $pdo->prepare(
            "INSERT INTO users (full_name, email, phone, password_hash, role, is_active)
             VALUES (?, ?, ?, ?, 'employee', 1)"
        );
        $userStmt->execute([
            $fullName,
            $email,
            $phone,
            password_hash($password, PASSWORD_BCRYPT),
        ]);
        $userId = (int) $pdo->lastInsertId();

        $empStmt = $pdo->prepare(
            "INSERT INTO employees (user_id, team_leader_id, employee_code, full_name, email, phone, designation, department, joining_date)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $empStmt->execute([
            $userId,
            $teamLeaderId,
            $employeeCode,
            $fullName,
            $email,
            $phone,
            $designation,
            $department,
            $joiningDate,
        ]);
        $employeeId = (int) $pdo->lastInsertId();

        log_activity(
            $pdo,
            (int) $admin['id'],
            $employeeId,
            'employee_added',
            "Added new employee {$fullName} ({$employeeCode}) to {$department}."
        );

        $pdo->commit();

        json_response(true, "Employee {$fullName} added successfully.", ['id' => $employeeId], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Failed to create employee record.', [], 500);
    }
}

function handle_update_employee(PDO $pdo, array $admin): void
{
    $input = get_json_input();
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);

    if ($id <= 0) {
        json_response(false, 'Valid employee ID is required.', [], 422);
    }

    $existingStmt = $pdo->prepare('SELECT * FROM employees WHERE id = ? LIMIT 1');
    $existingStmt->execute([$id]);
    $existing = $existingStmt->fetch();

    if (!$existing) {
        json_response(false, 'Employee record not found.', [], 404);
    }

    $employeeCode = strtoupper(clean_string($input['employee_code'] ?? ''));
    $fullName = clean_string($input['full_name'] ?? '');
    $email = strtolower(clean_string($input['email'] ?? ''));
    $phone = clean_string($input['phone'] ?? '');
    $designation = clean_string($input['designation'] ?? '');
    $department = clean_string($input['department'] ?? '');
    $joiningDate = clean_string($input['joining_date'] ?? '');
    $isActive = isset($input['is_active']) ? ((int) $input['is_active'] === 1 ? 1 : 0) : 1;
    $newPassword = (string) ($input['password'] ?? '');
    $teamLeaderId = !empty($input['team_leader_id']) ? (int) $input['team_leader_id'] : null;

    if ($employeeCode === '' || $fullName === '' || $email === '' || $phone === '' || $designation === '' || $department === '' || $joiningDate === '') {
        json_response(false, 'All employee information fields are required.', [], 422);
    }

    if (!preg_match('/^[A-Z0-9\-_]{3,30}$/', $employeeCode)) {
        json_response(false, 'Employee ID must be 3-30 characters (letters, numbers, hyphens, underscores).', [], 422);
    }

    if (!validate_email($email)) {
        json_response(false, 'Please provide a valid email address.', [], 422);
    }

    if (!validate_phone($phone)) {
        json_response(false, 'Please provide a valid phone number.', [], 422);
    }

    if (!validate_date($joiningDate)) {
        json_response(false, 'Please provide a valid joining date (YYYY-MM-DD).', [], 422);
    }

    if ($newPassword !== '' && strlen($newPassword) < 6) {
        json_response(false, 'New password must be at least 6 characters long.', [], 422);
    }

    if ($teamLeaderId !== null) {
        $tlCheck = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'team_leader' LIMIT 1");
        $tlCheck->execute([$teamLeaderId]);
        if (!$tlCheck->fetch()) {
            json_response(false, 'Selected Team Leader was not found.', [], 422);
        }
    }

    $dupCode = $pdo->prepare('SELECT id FROM employees WHERE employee_code = ? AND id != ? LIMIT 1');
    $dupCode->execute([$employeeCode, $id]);
    if ($dupCode->fetch()) {
        json_response(false, "Employee ID '{$employeeCode}' belongs to another employee.", [], 409);
    }

    $userId = (int) $existing['user_id'];
    $dupEmail = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
    $dupEmail->execute([$email, $userId]);
    if ($dupEmail->fetch()) {
        json_response(false, "Email '{$email}' is already in use by another account.", [], 409);
    }

    try {
        $pdo->beginTransaction();

        $newStatus = $isActive === 1 ? 'Active' : 'Blocked';
        if ($newPassword !== '') {
            $uStmt = $pdo->prepare(
                'UPDATE users SET full_name = ?, email = ?, phone = ?, is_active = ?, account_status = ?, password_hash = ? WHERE id = ?'
            );
            $uStmt->execute([
                $fullName,
                $email,
                $phone,
                $isActive,
                $newStatus,
                password_hash($newPassword, PASSWORD_BCRYPT),
                $userId,
            ]);
        } else {
            $uStmt = $pdo->prepare(
                'UPDATE users SET full_name = ?, email = ?, phone = ?, is_active = ?, account_status = ? WHERE id = ?'
            );
            $uStmt->execute([$fullName, $email, $phone, $isActive, $newStatus, $userId]);
        }

        $eStmt = $pdo->prepare(
            'UPDATE employees
             SET team_leader_id = ?, employee_code = ?, full_name = ?, email = ?, phone = ?, designation = ?, department = ?, joining_date = ?
             WHERE id = ?'
        );
        $eStmt->execute([
            $teamLeaderId,
            $employeeCode,
            $fullName,
            $email,
            $phone,
            $designation,
            $department,
            $joiningDate,
            $id,
        ]);

        log_activity(
            $pdo,
            (int) $admin['id'],
            $id,
            'employee_updated',
            "Updated profile information for {$fullName} ({$employeeCode})."
        );

        $pdo->commit();

        json_response(true, "Employee {$fullName} updated successfully.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Failed to update employee record.', [], 500);
    }
}

function handle_delete_employee(PDO $pdo, array $admin): void
{
    json_response(
        false,
        'Permanent deletion of employee records is disabled to preserve attendance and task history. Use Block / Deactivate instead.',
        [],
        405
    );
}
