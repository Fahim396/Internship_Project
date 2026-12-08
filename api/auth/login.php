<?php
/**
 * POST /api/auth/login.php
 * Authenticate Admin or Employee and start session.
 */

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}

require_api_csrf();

$input = get_json_input();
$email = strtolower(clean_string($input['email'] ?? ''));
$password = (string) ($input['password'] ?? '');
$loginRole = clean_string($input['role'] ?? '');

if (!in_array($loginRole, ['admin', 'team_leader', 'employee'], true)) {
    json_response(false, 'Please select a valid login portal (Admin, Team Leader, or Employee).', [], 422);
}

if ($email === '' || !validate_email($email)) {
    json_response(false, 'Please enter a valid email address.', [], 422);
}

if ($password === '') {
    json_response(false, 'Please enter your password.', [], 422);
}

$pdo = get_db();
$stmt = $pdo->prepare(
    'SELECT id, full_name, email, password_hash, role, is_active, account_status, approved_at, rejection_reason, theme_preference
     FROM users WHERE email = ? LIMIT 1'
);
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    json_response(false, 'Invalid email address or password.', [], 401);
}

$accountStatus = $user['account_status'] ?? 'Active';

if ($accountStatus === 'Pending') {
    if ($user['approved_at'] === null) {
        json_response(false, 'Your registration is Pending administrator approval. Please wait for approval email.', [], 403);
    }
    json_response(false, 'Your registration is approved! Please create your password using the setup link sent to your email before logging in.', [], 403);
}

if ($accountStatus === 'Rejected') {
    $reason = !empty($user['rejection_reason']) ? ' Reason: ' . $user['rejection_reason'] : '';
    json_response(false, 'Your registration request was rejected.' . $reason, [], 403);
}

if (empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
    json_response(false, 'Invalid email address or password.', [], 401);
}

if ($accountStatus === 'Blocked' || (int) $user['is_active'] !== 1) {
    json_response(false, 'Your account has been blocked or deactivated. Please contact the administrator.', [], 403);
}

if ($user['role'] !== $loginRole) {
    $portalMap = [
        'admin' => 'Admin Login',
        'team_leader' => 'Team Leader Login',
        'employee' => 'Employee Login',
    ];
    $expectedPortal = $portalMap[$user['role']] ?? 'the matching portal';
    json_response(
        false,
        "Access denied for this portal. Please switch to {$expectedPortal} to sign in.",
        [],
        403
    );
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['role'] = $user['role'];

if ($user['role'] === 'admin') {
    $redirect = url('admin/dashboard.php');
} elseif ($user['role'] === 'team_leader') {
    $redirect = url('team-leader/dashboard.php');
} else {
    $redirect = url('employee/dashboard.php');
}

json_response(true, 'Login successful. Redirecting to your dashboard...', [
    'role' => $user['role'],
    'full_name' => $user['full_name'],
    'redirect_url' => $redirect,
]);
