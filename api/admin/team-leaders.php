<?php
/**
 * /api/admin/team-leaders.php
 * CRUD REST API for Team Leader Management & Team Member Assignment (Admin only).
 */

require_once __DIR__ . '/../../includes/auth.php';

$admin = require_api_auth('admin');
require_api_csrf();

$pdo = get_db();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

switch ($method) {
    case 'GET':
        handle_get_team_leaders($pdo);
        break;
    case 'POST':
        handle_create_team_leader($pdo, $admin);
        break;
    case 'PUT':
        handle_update_team_leader($pdo, $admin);
        break;
    case 'DELETE':
        handle_delete_team_leader($pdo, $admin);
        break;
    default:
        json_response(false, 'Method not allowed.', [], 405);
}

function handle_get_team_leaders(PDO $pdo): void
{
    if (isset($_GET['all']) && $_GET['all'] === '1') {
        $stmt = $pdo->query(
            "SELECT u.id AS user_id, tl.id, tl.leader_code, u.full_name, tl.department, tl.designation
             FROM users u
             INNER JOIN team_leaders tl ON tl.user_id = u.id
             WHERE u.role = 'team_leader' AND u.is_active = 1 AND u.account_status = 'Active'
             ORDER BY u.full_name ASC"
        );
        json_response(true, 'Team leaders loaded.', ['team_leaders' => $stmt->fetchAll()]);
    }

    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $stmt = $pdo->prepare(
            "SELECT tl.*, u.is_active
             FROM team_leaders tl
             INNER JOIN users u ON u.id = tl.user_id
             WHERE tl.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $leader = $stmt->fetch();

        if (!$leader) {
            json_response(false, 'Team leader record not found.', [], 404);
        }

        $memStmt = $pdo->prepare(
            "SELECT e.id, e.employee_code, e.full_name, e.department, e.designation, e.team_leader_id
             FROM employees e
             ORDER BY e.full_name ASC"
        );
        $memStmt->execute();
        $allEmployees = $memStmt->fetchAll();

        json_response(true, 'Team leader details loaded.', [
            'team_leader' => $leader,
            'employees' => $allEmployees,
        ]);
    }

    $search = clean_string($_GET['search'] ?? '');
    $department = clean_string($_GET['department'] ?? '');
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(50, max(1, (int) ($_GET['limit'] ?? 10)));
    $offset = ($page - 1) * $limit;

    $where = ["u.role = 'team_leader'"];
    $params = [];

    if ($search !== '') {
        $where[] = '(tl.leader_code LIKE ? OR tl.full_name LIKE ? OR tl.email LIKE ? OR tl.designation LIKE ? OR tl.phone LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }

    if ($department !== '') {
        $where[] = 'tl.department = ?';
        $params[] = $department;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM team_leaders tl INNER JOIN users u ON u.id = tl.user_id {$whereSql}");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $listSql = "SELECT tl.*, u.is_active, u.account_status,
                       (SELECT COUNT(*) FROM employees e WHERE e.team_leader_id = tl.user_id) AS team_size
                FROM team_leaders tl
                INNER JOIN users u ON u.id = tl.user_id
                {$whereSql}
                ORDER BY tl.created_at DESC, tl.id DESC
                LIMIT {$limit} OFFSET {$offset}";
    $listStmt = $pdo->prepare($listSql);
    $listStmt->execute($params);
    $leaders = $listStmt->fetchAll();

    $deptStmt = $pdo->query('SELECT DISTINCT department FROM team_leaders ORDER BY department ASC');
    $departments = $deptStmt->fetchAll(PDO::FETCH_COLUMN);

    json_response(true, 'Team leaders retrieved successfully.', [
        'team_leaders' => $leaders,
        'departments' => $departments,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => max(1, (int) ceil($total / $limit)),
        ],
    ]);
}

function handle_create_team_leader(PDO $pdo, array $admin): void
{
    $input = get_json_input();

    $leaderCode = strtoupper(clean_string($input['leader_code'] ?? ''));
    $fullName = clean_string($input['full_name'] ?? '');
    $email = strtolower(clean_string($input['email'] ?? ''));
    $phone = clean_string($input['phone'] ?? '');
    $designation = clean_string($input['designation'] ?? '');
    $department = clean_string($input['department'] ?? '');
    $joiningDate = clean_string($input['joining_date'] ?? '');
    $password = (string) ($input['password'] ?? '');

    if ($leaderCode === '' || $fullName === '' || $email === '' || $phone === '' || $designation === '' || $department === '' || $joiningDate === '') {
        json_response(false, 'All Team Leader fields are required.', [], 422);
    }

    if (!preg_match('/^[A-Z0-9\-_]{3,30}$/', $leaderCode)) {
        json_response(false, 'Leader ID must be 3-30 characters (letters, numbers, hyphens, underscores).', [], 422);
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

    $dupCode = $pdo->prepare('SELECT id FROM team_leaders WHERE leader_code = ? LIMIT 1');
    $dupCode->execute([$leaderCode]);
    if ($dupCode->fetch()) {
        json_response(false, "Leader ID '{$leaderCode}' is already in use.", [], 409);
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
             VALUES (?, ?, ?, ?, 'team_leader', 1)"
        );
        $userStmt->execute([
            $fullName,
            $email,
            $phone,
            password_hash($password, PASSWORD_BCRYPT),
        ]);
        $userId = (int) $pdo->lastInsertId();

        $tlStmt = $pdo->prepare(
            "INSERT INTO team_leaders (user_id, leader_code, full_name, email, phone, designation, department, joining_date)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $tlStmt->execute([
            $userId,
            $leaderCode,
            $fullName,
            $email,
            $phone,
            $designation,
            $department,
            $joiningDate,
        ]);
        $tlId = (int) $pdo->lastInsertId();

        log_activity(
            $pdo,
            (int) $admin['id'],
            null,
            'team_leader_added',
            "Created Team Leader account {$fullName} ({$leaderCode}) for {$department}."
        );

        $pdo->commit();

        json_response(true, "Team Leader {$fullName} created successfully.", ['id' => $tlId, 'user_id' => $userId], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Failed to create Team Leader account.', [], 500);
    }
}

function handle_update_team_leader(PDO $pdo, array $admin): void
{
    $input = get_json_input();
    $action = clean_string($input['action'] ?? 'update');
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);

    if ($id <= 0) {
        json_response(false, 'Valid Team Leader ID is required.', [], 422);
    }

    $existingStmt = $pdo->prepare('SELECT * FROM team_leaders WHERE id = ? LIMIT 1');
    $existingStmt->execute([$id]);
    $existing = $existingStmt->fetch();

    if (!$existing) {
        json_response(false, 'Team Leader record not found.', [], 404);
    }

    $userId = (int) $existing['user_id'];

    if ($action === 'assign_members') {
        $employeeIds = $input['employee_ids'] ?? [];
        if (!is_array($employeeIds)) {
            json_response(false, 'Invalid employee list.', [], 422);
        }
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $employeeIds), fn($v) => $v > 0)));

        try {
            $pdo->beginTransaction();

            // Unassign employees currently assigned to this leader who are no longer checked
            $clearStmt = $pdo->prepare('UPDATE employees SET team_leader_id = NULL WHERE team_leader_id = ?');
            $clearStmt->execute([$userId]);

            if (!empty($cleanIds)) {
                $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
                $assignStmt = $pdo->prepare("UPDATE employees SET team_leader_id = ? WHERE id IN ({$placeholders})");
                $assignStmt->execute(array_merge([$userId], $cleanIds));
            }

            log_activity(
                $pdo,
                (int) $admin['id'],
                null,
                'team_updated',
                "Updated team members assigned to {$existing['full_name']} (" . count($cleanIds) . " member(s))."
            );

            $pdo->commit();
            json_response(true, "Team members updated for {$existing['full_name']}.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            json_response(false, 'Failed to update team assignments.', [], 500);
        }
    }

    // Standard profile update
    $leaderCode = strtoupper(clean_string($input['leader_code'] ?? ''));
    $fullName = clean_string($input['full_name'] ?? '');
    $email = strtolower(clean_string($input['email'] ?? ''));
    $phone = clean_string($input['phone'] ?? '');
    $designation = clean_string($input['designation'] ?? '');
    $department = clean_string($input['department'] ?? '');
    $joiningDate = clean_string($input['joining_date'] ?? '');
    $isActive = isset($input['is_active']) ? ((int) $input['is_active'] === 1 ? 1 : 0) : 1;
    $newPassword = (string) ($input['password'] ?? '');

    if ($leaderCode === '' || $fullName === '' || $email === '' || $phone === '' || $designation === '' || $department === '' || $joiningDate === '') {
        json_response(false, 'All Team Leader information fields are required.', [], 422);
    }
    if (!preg_match('/^[A-Z0-9\-_]{3,30}$/', $leaderCode)) {
        json_response(false, 'Leader ID must be 3-30 characters.', [], 422);
    }
    if (!validate_email($email)) {
        json_response(false, 'Please provide a valid email address.', [], 422);
    }
    if (!validate_phone($phone)) {
        json_response(false, 'Please provide a valid phone number.', [], 422);
    }
    if (!validate_date($joiningDate)) {
        json_response(false, 'Please provide a valid joining date.', [], 422);
    }
    if ($newPassword !== '' && strlen($newPassword) < 6) {
        json_response(false, 'New password must be at least 6 characters long.', [], 422);
    }

    $dupCode = $pdo->prepare('SELECT id FROM team_leaders WHERE leader_code = ? AND id != ? LIMIT 1');
    $dupCode->execute([$leaderCode, $id]);
    if ($dupCode->fetch()) {
        json_response(false, "Leader ID '{$leaderCode}' belongs to another Team Leader.", [], 409);
    }

    $dupEmail = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
    $dupEmail->execute([$email, $userId]);
    if ($dupEmail->fetch()) {
        json_response(false, "Email '{$email}' is already in use.", [], 409);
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

        $tlStmt = $pdo->prepare(
            'UPDATE team_leaders
             SET leader_code = ?, full_name = ?, email = ?, phone = ?, designation = ?, department = ?, joining_date = ?
             WHERE id = ?'
        );
        $tlStmt->execute([
            $leaderCode,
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
            null,
            'team_leader_updated',
            "Updated Team Leader {$fullName} ({$leaderCode})."
        );

        $pdo->commit();
        json_response(true, "Team Leader {$fullName} updated successfully.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Failed to update Team Leader.', [], 500);
    }
}

function handle_delete_team_leader(PDO $pdo, array $admin): void
{
    json_response(
        false,
        'Permanent deletion is disabled to preserve team and task history. Use Block / Deactivate instead.',
        [],
        405
    );
}
