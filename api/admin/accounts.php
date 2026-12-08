<?php
/**
 * /api/admin/accounts.php
 * Admin Registration Approval & Account Management API (Pending, Active, Blocked, Rejected).
 * Preserves all employee, attendance, and task history (never permanently deletes records).
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/mailer.php';

$admin = require_api_auth('admin');
require_api_csrf();

$pdo = get_db();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    handle_get_accounts($pdo);
} elseif ($method === 'PUT') {
    handle_account_action($pdo, $admin);
} else {
    json_response(false, 'Method not allowed.', [], 405);
}

function handle_get_accounts(PDO $pdo): void
{
    $search = clean_string($_GET['search'] ?? '');
    $role = clean_string($_GET['role'] ?? '');
    $status = clean_string($_GET['status'] ?? '');
    $requestsOnly = ($_GET['requests_only'] ?? '') === '1';
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(50, max(1, (int) ($_GET['limit'] ?? 10)));
    $offset = ($page - 1) * $limit;

    $where = ["u.role IN ('employee', 'team_leader')"];
    $params = [];

    if ($search !== '') {
        $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR COALESCE(e.employee_code, tl.leader_code) LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like);
    }

    if (in_array($role, ['employee', 'team_leader'], true)) {
        $where[] = 'u.role = ?';
        $params[] = $role;
    }

    if ($requestsOnly) {
        $where[] = "u.account_status = 'Pending' AND u.approved_at IS NULL";
    } elseif (in_array($status, ['Pending', 'Active', 'Blocked', 'Rejected'], true)) {
        $where[] = 'u.account_status = ?';
        $params[] = $status;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $countSql = "SELECT COUNT(*)
                 FROM users u
                 LEFT JOIN employees e ON e.user_id = u.id
                 LEFT JOIN team_leaders tl ON tl.user_id = u.id
                 {$whereSql}";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $listSql = "SELECT u.id AS user_id, u.full_name, u.email, u.phone, u.role, u.is_active,
                       u.account_status, u.approved_at, u.rejection_reason, u.created_at,
                       (u.password_hash IS NOT NULL) AS has_password,
                       COALESCE(e.employee_code, tl.leader_code) AS account_code,
                       COALESCE(e.designation, tl.designation) AS designation,
                       COALESCE(e.department, tl.department) AS department,
                       e.id AS employee_id, e.team_leader_id,
                       mgr.full_name AS team_leader_name
                FROM users u
                LEFT JOIN employees e ON e.user_id = u.id
                LEFT JOIN users mgr ON mgr.id = e.team_leader_id
                LEFT JOIN team_leaders tl ON tl.user_id = u.id
                {$whereSql}
                ORDER BY
                    FIELD(u.account_status, 'Pending', 'Active', 'Blocked', 'Rejected'),
                    u.created_at DESC, u.id DESC
                LIMIT {$limit} OFFSET {$offset}";
    $listStmt = $pdo->prepare($listSql);
    $listStmt->execute($params);
    $accounts = $listStmt->fetchAll();

    $sumStmt = $pdo->query(
        "SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN account_status = 'Pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN account_status = 'Pending' AND approved_at IS NULL THEN 1 ELSE 0 END) AS pending_approval,
            SUM(CASE WHEN account_status = 'Active' THEN 1 ELSE 0 END) AS active,
            SUM(CASE WHEN account_status = 'Blocked' THEN 1 ELSE 0 END) AS blocked,
            SUM(CASE WHEN account_status = 'Rejected' THEN 1 ELSE 0 END) AS rejected
         FROM users
         WHERE role IN ('employee', 'team_leader')"
    );
    $summary = $sumStmt->fetch() ?: [];

    json_response(true, 'Accounts loaded.', [
        'accounts' => $accounts,
        'summary' => [
            'total' => (int) ($summary['total'] ?? 0),
            'pending' => (int) ($summary['pending'] ?? 0),
            'pending_approval' => (int) ($summary['pending_approval'] ?? 0),
            'active' => (int) ($summary['active'] ?? 0),
            'blocked' => (int) ($summary['blocked'] ?? 0),
            'rejected' => (int) ($summary['rejected'] ?? 0),
        ],
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => max(1, (int) ceil($total / $limit)),
        ],
    ]);
}

function generate_next_code(PDO $pdo, string $role, int $userId): string
{
    if ($role === 'team_leader') {
        $prefix = 'TL-';
        $num = 1000 + $userId;
        $candidate = $prefix . $num;
        $chk = $pdo->prepare('SELECT id FROM team_leaders WHERE leader_code = ? LIMIT 1');
        while (true) {
            $chk->execute([$candidate]);
            if (!$chk->fetch()) {
                return $candidate;
            }
            $num++;
            $candidate = $prefix . $num;
        }
    }

    $prefix = 'EMP-';
    $num = 1000 + $userId;
    $candidate = $prefix . $num;
    $chk = $pdo->prepare('SELECT id FROM employees WHERE employee_code = ? LIMIT 1');
    while (true) {
        $chk->execute([$candidate]);
        if (!$chk->fetch()) {
            return $candidate;
        }
        $num++;
        $candidate = $prefix . $num;
    }
}

function handle_account_action(PDO $pdo, array $admin): void
{
    $input = get_json_input();
    $action = clean_string($input['action'] ?? '');
    $userId = (int) ($input['user_id'] ?? 0);

    if ($userId <= 0 || !in_array($action, ['approve', 'resend_setup', 'reject', 'block', 'reactivate'], true)) {
        json_response(false, 'Valid user ID and action are required.', [], 422);
    }

    if ($userId === (int) $admin['id']) {
        json_response(false, 'You cannot modify your own account status here.', [], 422);
    }

    $stmt = $pdo->prepare(
        "SELECT u.*, e.id AS employee_id, e.employee_code, tl.id AS tl_id, tl.leader_code
         FROM users u
         LEFT JOIN employees e ON e.user_id = u.id
         LEFT JOIN team_leaders tl ON tl.user_id = u.id
         WHERE u.id = ? AND u.role IN ('employee', 'team_leader')
         LIMIT 1"
    );
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        json_response(false, 'User account not found.', [], 404);
    }

    if ($action === 'approve') {
        if ($user['account_status'] !== 'Pending' || $user['approved_at'] !== null) {
            json_response(false, 'This registration request has already been processed.', [], 422);
        }

        $department = clean_string($input['department'] ?? 'General') ?: 'General';
        $customCode = strtoupper(clean_string($input['code'] ?? ''));
        $teamLeaderId = !empty($input['team_leader_id']) ? (int) $input['team_leader_id'] : null;

        if ($customCode !== '' && !preg_match('/^[A-Z0-9\-_]{3,30}$/', $customCode)) {
            json_response(false, 'ID code must be 3-30 characters (letters, numbers, hyphens, underscores).', [], 422);
        }

        $assignedCode = $customCode !== '' ? $customCode : generate_next_code($pdo, $user['role'], $userId);

        if ($user['role'] === 'team_leader') {
            $dup = $pdo->prepare('SELECT id FROM team_leaders WHERE leader_code = ? AND user_id != ? LIMIT 1');
            $dup->execute([$assignedCode, $userId]);
            if ($dup->fetch()) {
                json_response(false, "Leader ID '{$assignedCode}' is already in use.", [], 409);
            }
        } else {
            $dup = $pdo->prepare('SELECT id FROM employees WHERE employee_code = ? AND user_id != ? LIMIT 1');
            $dup->execute([$assignedCode, $userId]);
            if ($dup->fetch()) {
                json_response(false, "Employee ID '{$assignedCode}' is already in use.", [], 409);
            }
            if ($teamLeaderId !== null) {
                $tlChk = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'team_leader' AND account_status = 'Active' LIMIT 1");
                $tlChk->execute([$teamLeaderId]);
                if (!$tlChk->fetch()) {
                    json_response(false, 'Selected Team Leader is not active.', [], 422);
                }
            }
        }

        try {
            $pdo->beginTransaction();

            $uUpd = $pdo->prepare(
                "UPDATE users SET approved_by = ?, approved_at = NOW(), rejection_reason = NULL WHERE id = ?"
            );
            $uUpd->execute([(int) $admin['id'], $userId]);

            if ($user['role'] === 'team_leader') {
                $pUpd = $pdo->prepare('UPDATE team_leaders SET leader_code = ?, department = ? WHERE user_id = ?');
                $pUpd->execute([$assignedCode, $department, $userId]);
            } else {
                $pUpd = $pdo->prepare('UPDATE employees SET employee_code = ?, department = ?, team_leader_id = ? WHERE user_id = ?');
                $pUpd->execute([$assignedCode, $department, $teamLeaderId, $userId]);
            }

            $rawToken = create_password_token($pdo, $userId, 'setup', 1440); // 24 hours
            $roleLabel = $user['role'] === 'team_leader' ? 'Team Leader' : 'Employee';

            log_activity(
                $pdo,
                (int) $admin['id'],
                $user['employee_id'] ? (int) $user['employee_id'] : null,
                'account_approved',
                "Approved {$roleLabel} registration for {$user['full_name']} ({$assignedCode}) and sent password setup email."
            );

            $pdo->commit();

            $mail = send_password_setup_email($user['email'], $user['full_name'], $roleLabel, $rawToken);
            $respData = [
                'driver' => $mail['driver'],
                'email_sent' => $mail['sent'],
            ];
            if ($mail['driver'] !== 'smtp') {
                $respData['setup_link'] = $mail['link'];
            }

            json_response(
                true,
                "Approved {$user['full_name']}. Password setup email prepared for {$user['email']}.",
                $respData
            );
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            json_response(false, 'Failed to approve registration request.', [], 500);
        }
    }

    if ($action === 'resend_setup') {
        if ($user['account_status'] !== 'Pending' || $user['approved_at'] === null || !empty($user['password_hash'])) {
            json_response(false, 'This user is not awaiting password setup.', [], 422);
        }

        try {
            $pdo->beginTransaction();
            $rawToken = create_password_token($pdo, $userId, 'setup', 1440);
            $roleLabel = $user['role'] === 'team_leader' ? 'Team Leader' : 'Employee';
            log_activity(
                $pdo,
                (int) $admin['id'],
                $user['employee_id'] ? (int) $user['employee_id'] : null,
                'setup_link_resent',
                "Resent password setup link to {$user['full_name']} ({$user['email']})."
            );
            $pdo->commit();

            $mail = send_password_setup_email($user['email'], $user['full_name'], $roleLabel, $rawToken);
            $respData = ['driver' => $mail['driver'], 'email_sent' => $mail['sent']];
            if ($mail['driver'] !== 'smtp') {
                $respData['setup_link'] = $mail['link'];
            }
            json_response(true, "Password setup link resent to {$user['email']}.", $respData);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            json_response(false, 'Failed to resend setup link.', [], 500);
        }
    }

    if ($action === 'reject') {
        if ($user['account_status'] !== 'Pending') {
            json_response(false, 'Only Pending registration requests can be rejected.', [], 422);
        }
        $reason = clean_string($input['reason'] ?? '');

        try {
            $pdo->beginTransaction();

            $upd = $pdo->prepare(
                "UPDATE users SET account_status = 'Rejected', is_active = 0, rejection_reason = ? WHERE id = ?"
            );
            $upd->execute([$reason !== '' ? $reason : 'Declined by administrator.', $userId]);

            $inv = $pdo->prepare('UPDATE password_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL');
            $inv->execute([$userId]);

            log_activity(
                $pdo,
                (int) $admin['id'],
                $user['employee_id'] ? (int) $user['employee_id'] : null,
                'account_rejected',
                "Rejected registration request for {$user['full_name']} ({$user['email']})."
            );

            $pdo->commit();
            json_response(true, "Registration request for {$user['full_name']} has been rejected.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            json_response(false, 'Failed to reject registration request.', [], 500);
        }
    }

    if ($action === 'block') {
        if ($user['account_status'] === 'Blocked') {
            json_response(false, 'This account is already blocked.', [], 422);
        }

        try {
            $pdo->beginTransaction();

            $upd = $pdo->prepare("UPDATE users SET account_status = 'Blocked', is_active = 0 WHERE id = ?");
            $upd->execute([$userId]);

            $inv = $pdo->prepare('UPDATE password_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL');
            $inv->execute([$userId]);

            log_activity(
                $pdo,
                (int) $admin['id'],
                $user['employee_id'] ? (int) $user['employee_id'] : null,
                'account_blocked',
                "Blocked account for {$user['full_name']} ({$user['email']}). Attendance and task history preserved."
            );

            $pdo->commit();
            json_response(true, "{$user['full_name']}'s account has been blocked. Historical records remain preserved.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            json_response(false, 'Failed to block account.', [], 500);
        }
    }

    if ($action === 'reactivate') {
        if ($user['account_status'] !== 'Blocked') {
            json_response(false, 'Only Blocked accounts can be reactivated.', [], 422);
        }

        try {
            $pdo->beginTransaction();

            if (!empty($user['password_hash'])) {
                $upd = $pdo->prepare("UPDATE users SET account_status = 'Active', is_active = 1 WHERE id = ?");
                $upd->execute([$userId]);
                $msg = "{$user['full_name']}'s account has been reactivated.";
            } else {
                $upd = $pdo->prepare("UPDATE users SET account_status = 'Pending', is_active = 0 WHERE id = ?");
                $upd->execute([$userId]);
                $msg = "{$user['full_name']}'s account restored to Pending (awaiting password setup).";
            }

            log_activity(
                $pdo,
                (int) $admin['id'],
                $user['employee_id'] ? (int) $user['employee_id'] : null,
                'account_reactivated',
                "Reactivated account for {$user['full_name']} ({$user['email']})."
            );

            $pdo->commit();
            json_response(true, $msg);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            json_response(false, 'Failed to reactivate account.', [], 500);
        }
    }
}
