<?php
/**
 * /api/auth/reset-password.php
 * GET: Validate setup/reset token status.
 * POST: Set or reset password using single-use expiring token.
 */

require_once __DIR__ . '/../../includes/auth.php';

$pdo = get_db();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

function fetch_valid_token_record(PDO $pdo, string $rawToken): ?array
{
    if ($rawToken === '' || !preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
        return null;
    }
    $tokenHash = hash('sha256', $rawToken);
    $stmt = $pdo->prepare(
        "SELECT pt.id AS token_id, pt.user_id, pt.token_type, pt.expires_at, pt.used_at,
                u.full_name, u.email, u.role, u.account_status, u.is_active, u.approved_at
         FROM password_tokens pt
         INNER JOIN users u ON u.id = pt.user_id
         WHERE pt.token_hash = ?
         LIMIT 1"
    );
    $stmt->execute([$tokenHash]);
    return $stmt->fetch() ?: null;
}

if ($method === 'GET') {
    $rawToken = clean_string($_GET['token'] ?? '');
    $record = fetch_valid_token_record($pdo, $rawToken);

    if (!$record) {
        json_response(false, 'This password link is invalid.', [], 404);
    }
    if ($record['used_at'] !== null) {
        json_response(false, 'This password link has already been used.', [], 410);
    }
    if (strtotime($record['expires_at']) < time()) {
        json_response(false, 'This password link has expired. Please request a new one.', [], 410);
    }
    if (in_array($record['account_status'], ['Blocked', 'Rejected'], true)) {
        json_response(false, 'This account is not eligible for password setup or reset.', [], 403);
    }
    if ($record['token_type'] === 'setup' && $record['approved_at'] === null) {
        json_response(false, 'This registration has not been approved by an administrator.', [], 403);
    }

    json_response(true, 'Token is valid.', [
        'token_type' => $record['token_type'],
        'full_name' => $record['full_name'],
        'email' => $record['email'],
        'role' => $record['role'],
    ]);
}

if ($method === 'POST') {
    require_api_csrf();

    $input = get_json_input();
    $rawToken = clean_string($input['token'] ?? '');
    $password = (string) ($input['password'] ?? '');
    $confirmPassword = (string) ($input['confirm_password'] ?? '');

    if (strlen($password) < 8) {
        json_response(false, 'Password must be at least 8 characters long.', [], 422);
    }
    if ($password !== $confirmPassword) {
        json_response(false, 'Passwords do not match.', [], 422);
    }

    try {
        $pdo->beginTransaction();

        $tokenHash = hash('sha256', $rawToken);
        $stmt = $pdo->prepare(
            "SELECT pt.id AS token_id, pt.user_id, pt.token_type, pt.expires_at, pt.used_at,
                    u.full_name, u.email, u.role, u.account_status, u.is_active, u.approved_at
             FROM password_tokens pt
             INNER JOIN users u ON u.id = pt.user_id
             WHERE pt.token_hash = ?
             FOR UPDATE"
        );
        $stmt->execute([$tokenHash]);
        $record = $stmt->fetch();

        if (!$record) {
            $pdo->rollBack();
            json_response(false, 'Invalid password link.', [], 404);
        }
        if ($record['used_at'] !== null) {
            $pdo->rollBack();
            json_response(false, 'This password link has already been used.', [], 410);
        }
        if (strtotime($record['expires_at']) < time()) {
            $pdo->rollBack();
            json_response(false, 'This password link has expired.', [], 410);
        }
        if (in_array($record['account_status'], ['Blocked', 'Rejected'], true)) {
            $pdo->rollBack();
            json_response(false, 'Account is blocked or rejected.', [], 403);
        }
        if ($record['token_type'] === 'setup' && $record['approved_at'] === null) {
            $pdo->rollBack();
            json_response(false, 'Account has not been approved yet.', [], 403);
        }

        $newHash = password_hash($password, PASSWORD_BCRYPT);

        if ($record['token_type'] === 'setup') {
            $updUser = $pdo->prepare(
                "UPDATE users SET password_hash = ?, account_status = 'Active', is_active = 1 WHERE id = ?"
            );
            $updUser->execute([$newHash, (int) $record['user_id']]);
            $actionType = 'account_activated';
            $desc = "{$record['full_name']} completed password setup and activated their account.";
            $msg = 'Password created successfully! Your account is now Active and you can sign in.';
        } else {
            $updUser = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $updUser->execute([$newHash, (int) $record['user_id']]);
            $actionType = 'password_reset';
            $desc = "{$record['full_name']} reset their password.";
            $msg = 'Password reset successfully! You can now sign in with your new password.';
        }

        $markUsed = $pdo->prepare('UPDATE password_tokens SET used_at = NOW() WHERE id = ?');
        $markUsed->execute([(int) $record['token_id']]);

        log_activity($pdo, (int) $record['user_id'], null, $actionType, $desc);

        $pdo->commit();

        json_response(true, $msg, ['login_url' => url('login.php')]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Failed to save new password.', [], 500);
    }
}

json_response(false, 'Method not allowed.', [], 405);
