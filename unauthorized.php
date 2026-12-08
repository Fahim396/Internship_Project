<?php
/**
 * 403 Unauthorized Access Page
 */

require_once __DIR__ . '/includes/auth.php';
$user = current_user();
$homeUrl = url('login.php');
if ($user) {
    if ($user['role'] === 'admin') {
        $homeUrl = url('admin/dashboard.php');
    } elseif ($user['role'] === 'team_leader') {
        $homeUrl = url('team-leader/dashboard.php');
    } else {
        $homeUrl = url('employee/dashboard.php');
    }
}
$theme = ($user && ($user['theme_preference'] ?? 'light') === 'dark') ? 'dark' : 'light';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Restricted | <?= e(APP_SHORT_NAME) ?></title>
    <?php if (!$user): ?>
    <script>
        (function () {
            var t = localStorage.getItem('wp_guest_theme') || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/styles.css')) ?>">
</head>
<body class="auth-body">
<div class="status-page">
    <div class="status-card">
        <div class="status-code">403</div>
        <h1>Access Restricted</h1>
        <p>You do not have permission to view this page with your current account role.</p>
        <div class="status-actions">
            <a href="<?= e($homeUrl) ?>" class="btn btn-primary">Return to My Dashboard</a>
            <a href="<?= e(url('logout.php')) ?>" class="btn btn-secondary">Switch Account</a>
        </div>
    </div>
</div>
</body>
</html>
