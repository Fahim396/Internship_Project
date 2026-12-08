<?php
/**
 * POST /api/auth/register.php
 * Self-registration for Employee and Team Leader accounts (starts as Pending).
 */

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}

require_api_csrf();

$input = get_json_input();
$fullName = clean_string($input['full_name'] ?? '');
$email = strtolower(clean_string($input['email'] ?? ''));
$phone = clean_string($input['phone'] ?? '');
$designation = clean_string($input['designation'] ?? '');
$role = clean_string($input['role'] ?? '');

if ($fullName === '' || $email === '' || $phone === '' || $designation === '' || $role === '') {
    json_response(false, 'Full name, email, phone number, designation, and role are required.', [], 422);
}

if (!in_array($role, ['employee', 'team_leader'], true)) {
    json_response(false, 'Registration is only available for Employee or Team Leader roles.', [], 422);
}

if (!validate_email($email)) {
    json_response(false, 'Please provide a valid email address.', [], 422);
}

if (!validate_phone($phone)) {
    json_response(false, 'Please provide a valid phone number.', [], 422);
}

$pdo = get_db();

$dupStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$dupStmt->execute([$email]);
if ($dupStmt->fetch()) {
    json_response(false, 'An account with this email address already exists.', [], 409);
}

try {
    $pdo->beginTransaction();

    $uStmt = $pdo->prepare(
        "INSERT INTO users (full_name, email, phone, password_hash, role, is_active, account_status)
         VALUES (?, ?, ?, NULL, ?, 0, 'Pending')"
    );
    $uStmt->execute([$fullName, $email, $phone, $role]);
    $userId = (int) $pdo->lastInsertId();

    $today = date('Y-m-d');
    $activityEmpId = null;

    if ($role === 'team_leader') {
        $tempCode = 'TL-P' . $userId;
        $tlStmt = $pdo->prepare(
            "INSERT INTO team_leaders (user_id, leader_code, full_name, email, phone, designation, department, joining_date)
             VALUES (?, ?, ?, ?, ?, ?, 'General', ?)"
        );
        $tlStmt->execute([$userId, $tempCode, $fullName, $email, $phone, $designation, $today]);
    } else {
        $tempCode = 'EMP-P' . $userId;
        $empStmt = $pdo->prepare(
            "INSERT INTO employees (user_id, employee_code, full_name, email, phone, designation, department, joining_date)
             VALUES (?, ?, ?, ?, ?, ?, 'General', ?)"
        );
        $empStmt->execute([$userId, $tempCode, $fullName, $email, $phone, $designation, $today]);
        $activityEmpId = (int) $pdo->lastInsertId();
    }

    $roleLabel = $role === 'team_leader' ? 'Team Leader' : 'Employee';
    log_activity(
        $pdo,
        $userId,
        $activityEmpId,
        'account_registered',
        "New {$roleLabel} registration request submitted by {$fullName} ({$email})."
    );

    $pdo->commit();

    json_response(
        true,
        'Registration submitted! Your account is Pending administrator approval. Once approved, you will receive a password setup link by email.',
        ['account_status' => 'Pending'],
        201
    );
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response(false, 'Failed to submit registration. Please try again.', [], 500);
}
