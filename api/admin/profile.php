<?php
/**
 * /api/admin/profile.php
 * View and update Admin profile & password.
 */

require_once __DIR__ . '/../../includes/auth.php';

$admin = require_api_auth('admin');
require_api_csrf();

$pdo = get_db();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    json_response(true, 'Admin profile loaded.', ['profile' => $admin]);
}

if ($method === 'PUT') {
    $input = get_json_input();
    $fullName = clean_string($input['full_name'] ?? '');
    $email = strtolower(clean_string($input['email'] ?? ''));
    $phone = clean_string($input['phone'] ?? '');
    $currentPassword = (string) ($input['current_password'] ?? '');
    $newPassword = (string) ($input['new_password'] ?? '');
    $confirmPassword = (string) ($input['confirm_password'] ?? '');

    if ($fullName === '' || $email === '') {
        json_response(false, 'Full name and email address are required.', [], 422);
    }
    if (!validate_email($email)) {
        json_response(false, 'Please provide a valid email address.', [], 422);
    }
    if ($phone !== '' && !validate_phone($phone)) {
        json_response(false, 'Please provide a valid phone number.', [], 422);
    }

    $dupStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
    $dupStmt->execute([$email, (int) $admin['id']]);
    if ($dupStmt->fetch()) {
        json_response(false, 'Email address is already in use.', [], 409);
    }

    if ($newPassword !== '') {
        if (strlen($newPassword) < 8) {
            json_response(false, 'New password must be at least 8 characters.', [], 422);
        }
        if ($confirmPassword !== '' && $newPassword !== $confirmPassword) {
            json_response(false, 'New passwords do not match.', [], 422);
        }
        $pwStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $pwStmt->execute([(int) $admin['id']]);
        $pwRow = $pwStmt->fetch();
        if (!$pwRow || !password_verify($currentPassword, $pwRow['password_hash'])) {
            json_response(false, 'Current password is incorrect.', [], 422);
        }

        $upd = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, password_hash = ? WHERE id = ?');
        $upd->execute([
            $fullName,
            $email,
            $phone !== '' ? $phone : null,
            password_hash($newPassword, PASSWORD_BCRYPT),
            (int) $admin['id'],
        ]);
    } else {
        $upd = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?');
        $upd->execute([
            $fullName,
            $email,
            $phone !== '' ? $phone : null,
            (int) $admin['id'],
        ]);
    }

    json_response(true, 'Admin profile updated successfully.');
}

json_response(false, 'Method not allowed.', [], 405);
