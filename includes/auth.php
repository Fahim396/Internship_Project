<?php
/**
 * Authentication, Session, CSRF, and Role-Based Access Control Helpers
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL !== '' ? BASE_URL : '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Generate or return the session CSRF token.
 */
function get_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token from X-CSRF-Token header or request payload.
 */
function verify_csrf_token(?string $token = null): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if ($sessionToken === '') {
        return false;
    }
    $provided = $token ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($provided) && hash_equals($sessionToken, $provided);
}

/**
 * Enforce CSRF validation for mutating API methods.
 */
function require_api_csrf(): void
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        if (!verify_csrf_token()) {
            json_response(false, 'Security token mismatch. Please refresh the page and try again.', [], 403);
        }
    }
}

/**
 * Fetch the currently authenticated user (with employee details if applicable).
 */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT u.id, u.full_name, u.email, u.phone, u.role, u.is_active,
                u.account_status, u.approved_at, u.theme_preference,
                e.id AS employee_id, e.team_leader_id, e.employee_code, e.designation, e.department, e.joining_date,
                tl_emp.full_name AS assigned_team_leader_name,
                tl.id AS team_leader_profile_id, tl.leader_code,
                COALESCE(e.designation, tl.designation) AS effective_designation,
                COALESCE(e.department, tl.department) AS effective_department,
                COALESCE(e.joining_date, tl.joining_date) AS effective_joining_date
         FROM users u
         LEFT JOIN employees e ON e.user_id = u.id
         LEFT JOIN users tl_emp ON tl_emp.id = e.team_leader_id
         LEFT JOIN team_leaders tl ON tl.user_id = u.id
         WHERE u.id = ? LIMIT 1'
    );
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || (int) $user['is_active'] !== 1 || ($user['account_status'] ?? 'Active') !== 'Active') {
        $_SESSION = [];
        return null;
    }

    return $user;
}

/**
 * Check if a user is currently logged in.
 */
function is_logged_in(): bool
{
    return current_user() !== null;
}

/**
 * Redirect authenticated user to their role's dashboard.
 */
function redirect_to_dashboard(string $role): void
{
    if ($role === 'admin') {
        header('Location: ' . url('admin/dashboard.php'));
    } elseif ($role === 'team_leader') {
        header('Location: ' . url('team-leader/dashboard.php'));
    } else {
        header('Location: ' . url('employee/dashboard.php'));
    }
    exit;
}

/**
 * Page guard: ensure user is logged in.
 */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: ' . url('login.php'));
        exit;
    }
    return $user;
}

/**
 * Page guard: ensure user has the required role.
 */
function require_role(string $requiredRole): array
{
    $user = require_login();
    if ($user['role'] !== $requiredRole) {
        header('Location: ' . url('unauthorized.php'));
        exit;
    }
    return $user;
}

/**
 * API guard: return 401/403 JSON on unauthenticated or unauthorized access.
 */
function require_api_auth(?string $requiredRole = null): array
{
    $user = current_user();
    if (!$user) {
        json_response(false, 'Authentication required. Please log in.', [], 401);
    }

    if ($requiredRole !== null && $user['role'] !== $requiredRole) {
        json_response(false, 'You do not have permission to perform this action.', [], 403);
    }

    return $user;
}
