<?php
/**
 * /api/employee/profile.php
 * GET: Load employee personal profile.
 * PUT: Update permitted profile fields (full_name, phone) and optional password change.
 */

require_once __DIR__ . '/../../includes/auth.php';

$user = require_api_auth('employee');
require_api_csrf();

$employeeId = (int) ($user['employee_id'] ?? 0);
if ($employeeId <= 0) {
    json_response(false, 'Employee profile not found.', [], 404);
}

$pdo = get_db();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    json_response(true, 'Profile loaded.', ['profile' => $user]);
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
        $pwStmt->execute([(int) $user['id']]);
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
                (int) $user['id'],
            ]);
        } else {
            $uStmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?');
            $uStmt->execute([$fullName, $phone, (int) $user['id']]);
        }

        $eStmt = $pdo->prepare('UPDATE employees SET full_name = ?, phone = ? WHERE id = ?');
        $eStmt->execute([$fullName, $phone, $employeeId]);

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
