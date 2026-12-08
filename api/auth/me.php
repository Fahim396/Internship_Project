<?php
/**
 * GET /api/auth/me.php
 * Return authenticated user details.
 */

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(false, 'Method not allowed.', [], 405);
}

$user = require_api_auth();
json_response(true, 'Authenticated user loaded.', ['user' => $user]);
