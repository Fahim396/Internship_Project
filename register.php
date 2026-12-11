<?php
/**
 * Public self-registration is disabled. Redirect to Login.
 */

require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if ($user) {
    redirect_to_dashboard($user['role']);
}

header('Location: ' . url('login.php'));
exit;
