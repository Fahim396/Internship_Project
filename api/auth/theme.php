<?php
/**
 * POST /api/auth/theme.php
 * Persist each user's Dark/Light mode preference independently in MySQL.
 */

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}

$user = require_api_auth();
require_api_csrf();

$input = get_json_input();
$theme = clean_string($input['theme'] ?? '');

if (!in_array($theme, ['light', 'dark'], true)) {
    json_response(false, 'Invalid theme preference.', [], 422);
}

$pdo = get_db();
$stmt = $pdo->prepare('UPDATE users SET theme_preference = ? WHERE id = ?');
$stmt->execute([$theme, (int) $user['id']]);

json_response(true, 'Theme preference saved.', ['theme' => $theme]);
