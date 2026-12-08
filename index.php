<?php
/**
 * Application Entry Point
 * Redirects authenticated users to their role-specific dashboard, or to Login.
 */

require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if ($user) {
    redirect_to_dashboard($user['role']);
}

header('Location: ' . url('login.php'));
exit;
