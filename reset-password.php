<?php
/**
 * Public Password Setup & Reset Page
 * Handles single-use expiring tokens for both approved registration setup and forgot-password reset.
 */

require_once __DIR__ . '/includes/auth.php';

$token = clean_string($_GET['token'] ?? '');
$csrfToken = get_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <title>Set Password | <?= e(APP_NAME) ?></title>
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
    <div class="auth-card" id="resetPasswordCard" data-token="<?= e($token) ?>">
        <div class="auth-card-top">
            <div class="auth-card-header">
                <h2 id="resetHeading">Verify Password Link</h2>
                <p id="resetSubheading">Checking your secure link...</p>
            </div>
            <button type="button" class="theme-toggle-btn" id="guestThemeToggle" aria-label="Toggle Dark or Light Mode" title="Toggle Theme"></button>
        </div>

        <div class="alert alert-danger" id="resetError" hidden></div>
        <div class="alert alert-success" id="resetSuccess" hidden></div>

        <form id="resetPasswordForm" hidden novalidate>
            <div class="form-group">
                <label for="resetNewPassword" class="form-label">New Password <span class="required">*</span></label>
                <input type="password" id="resetNewPassword" class="form-control"
                       placeholder="Minimum 8 characters" minlength="8" required>
            </div>

            <div class="form-group">
                <label for="resetConfirmPassword" class="form-label">Confirm Password <span class="required">*</span></label>
                <input type="password" id="resetConfirmPassword" class="form-control"
                       placeholder="Re-enter your password" minlength="8" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block" id="resetSubmitBtn">
                Save Password
            </button>
        </form>

        <div class="auth-links-footer">
            <a href="<?= e(url('login.php')) ?>">&larr; Go to Sign In</a>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<script src="<?= e(url('assets/js/auth.js')) ?>"></script>
</body>
</html>
