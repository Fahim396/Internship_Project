<?php
/**
 * Shared Utility, Validation, and Response Helpers
 */

require_once __DIR__ . '/../config/app.php';

/**
 * HTML-escape output safely.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Trim and normalize whitespace from string input.
 */
function clean_string(?string $value): string
{
    return trim((string) ($value ?? ''));
}

/**
 * Validate email address format.
 */
function validate_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate YYYY-MM-DD date string.
 */
function validate_date(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

/**
 * Validate phone number (7 to 20 digits, optional +, spaces, hyphens, parentheses).
 */
function validate_phone(string $phone): bool
{
    return preg_match('/^[0-9+\-\s()]{7,20}$/', $phone) === 1;
}

/**
 * Send standardized JSON response and terminate.
 */
function json_response(bool $success, string $message, array $data = [], int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    $payload = [
        'success' => $success,
        'message' => $message,
    ];

    if (!empty($data)) {
        $payload['data'] = $data;
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Parse JSON request body or fallback to $_POST.
 */
function get_json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw !== false && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return is_array($_POST) ? $_POST : [];
}

/**
 * Determine Present vs Late based on check-in timestamp.
 */
function determine_attendance_status(string $checkInDateTime): string
{
    $timePart = date('H:i:s', strtotime($checkInDateTime));
    return ($timePart > LATE_CUTOFF_TIME) ? 'Late' : 'Present';
}

/**
 * Record an entry in activity_logs for the Admin Dashboard feed.
 */
function log_activity(PDO $pdo, int $userId, ?int $employeeId, string $actionType, string $description): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO activity_logs (user_id, employee_id, action_type, description) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $employeeId, $actionType, $description]);
}

/**
 * Build a URL relative to BASE_URL.
 */
function url(string $path = ''): string
{
    $cleanPath = ltrim($path, '/');
    return BASE_URL . ($cleanPath !== '' ? '/' . $cleanPath : '');
}
