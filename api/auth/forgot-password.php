<?php
/**
 * POST /api/auth/forgot-password.php
 * Generates a single-use expiring password reset token and emails the reset link.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}

require_api_csrf();

$input = get_json_input();
$email = strtolower(clean_string($input['email'] ?? ''));

if ($email === '' || !validate_email($email)) {
    json_response(false, 'Please enter a valid email address.', [], 422);
}

$pdo = get_db();
$stmt = $pdo->prepare(
    'SELECT id, full_name, email, account_status, is_active, password_hash FROM users WHERE email = ? LIMIT 1'
);
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user && $user['account_status'] === 'Active' && (int) $user['is_active'] === 1 && !empty($user['password_hash'])) {
    try {
        $pdo->beginTransaction();
        $rawToken = create_password_token($pdo, (int) $user['id'], 'reset', 60);
        log_activity(
            $pdo,
            (int) $user['id'],
            null,
            'password_reset_requested',
            "Password reset requested for {$user['email']}."
        );
        $pdo->commit();

        send_password_reset_email($user['email'], $user['full_name'], $rawToken);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Unable to process password reset right now. Please try again.', [], 500);
    }
}

// Generic message to prevent email enumeration
json_response(
    true,
    'If an active account exists for that email address, a password reset link has been sent.'
);
