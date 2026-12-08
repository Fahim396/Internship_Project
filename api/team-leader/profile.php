<?php
/**
 * /api/team-leader/profile.php
 * View and update Team Leader profile & password.
 */

require_once __DIR__ . '/../../includes/auth.php';

$leader = require_api_auth('team_leader');
require_api_csrf();

$pdo = get_db();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    json_response(true, 'Team Leader profile loaded.', ['profile' => $leader]);
}

if ($method === 'PUT') {
    $input = get_json_input();
    $fullName = clean_string($input['full_name'] ?? '');
    $phone = clean_string($input['phone'] ?? '');
    $currentPassword = (string) ($input['current_password'] ?? '');
    $newPassword = (string) ($input['new_password'] ?? '');
    $confirmPassword = (string) ($input['confirm_password'] ?? '');

    if ($fullName === '' || $phone === '') {
        json_response(false, 'Full name and phone number are required.', [], 422);
    }
    if (!validate_phone($phone)) {
        json_response(false, 'Please provide a valid phone number.', [], 422);
    }

    if ($newPassword !== '') {
        if (strlen($newPassword) < 8) {
            json_response(false, 'New password must be at least 8 characters.', [], 422);
        }
        if ($confirmPassword !== '' && $newPassword !== $confirmPassword) {
            json_response(false, 'New passwords do not match.', [], 422);
        }
        $pwStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $pwStmt->execute([(int) $leader['id']]);
        $pwRow = $pwStmt->fetch();
        if (!$pwRow || !password_verify($currentPassword, $pwRow['password_hash'])) {
            json_response(false, 'Current password is incorrect.', [], 422);
        }
    }

    try {
        $pdo->beginTransaction();

        if ($newPassword !== '') {
            $uStmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, password_hash = ? WHERE id = ?');
            $uStmt->execute([
                $fullName,
                $phone,
                password_hash($newPassword, PASSWORD_BCRYPT),
                (int) $leader['id'],
            ]);
        } else {
            $uStmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?');
            $uStmt->execute([$fullName, $phone, (int) $leader['id']]);
        }

        $tlStmt = $pdo->prepare('UPDATE team_leaders SET full_name = ?, phone = ? WHERE user_id = ?');
        $tlStmt->execute([$fullName, $phone, (int) $leader['id']]);

        $pdo->commit();
        json_response(true, 'Your profile has been updated successfully.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Failed to update profile.', [], 500);
    }
}

json_response(false, 'Method not allowed.', [], 405);
