<?php
/**
 * Public Forgot Password Page
 */

require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if ($user) {
    redirect_to_dashboard($user['role']);
}

$csrfToken = get_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <title>Forgot Password | <?= e(APP_NAME) ?></title>
    <script>
        (function () {
            var t = localStorage.getItem('wp_guest_theme') || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    <link rel="stylesheet" href="<?= e(url('assets/css/styles.css')) ?>">
</head>
<body class="auth-body">
<div class="status-page">
    <div class="auth-card">
        <div class="auth-card-top">
            <div class="auth-card-header">
                <h2>Forgot Password</h2>
                <p>Enter your work email to receive a secure password reset link.</p>
            </div>
            <button type="button" class="theme-toggle-btn" id="guestThemeToggle" aria-label="Toggle Dark or Light Mode" title="Toggle Theme"></button>
        </div>

        <div class="alert alert-danger" id="forgotError" hidden></div>
        <div class="alert alert-success" id="forgotSuccess" hidden></div>

        <form id="forgotPasswordForm" novalidate>
            <div class="form-group">
                <label for="forgotEmail" class="form-label">Work Email Address</label>
                <input type="email" id="forgotEmail" class="form-control" placeholder="name@company.com" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block" id="forgotSubmitBtn">
                Send Reset Link
            </button>
        </form>

        <div class="auth-links-footer">
            <a href="<?= e(url('login.php')) ?>">&larr; Back to Sign In</a>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<script src="<?= e(url('assets/js/auth.js')) ?>"></script>
</body>
</html>
