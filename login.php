<?php
/**
 * Public Login Page
 * Supports separate Admin Login and Employee Login portals.
 */

require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if ($user) {
    redirect_to_dashboard($user['role']);
}

$csrfToken = get_csrf_token();
$loggedOut = isset($_GET['logged_out']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <title>Sign In | <?= e(APP_NAME) ?></title>
    <script>
        (function () {
            var t = localStorage.getItem('wp_guest_theme') || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    <link rel="stylesheet" href="<?= e(url('assets/css/styles.css')) ?>">
</head>
<body class="auth-body">
<div class="auth-layout">
    <div class="auth-showcase">
        <div class="showcase-brand">
            <div class="brand-logo brand-logo-lg">WP</div>
            <div>
                <h2 class="showcase-name"><?= e(APP_SHORT_NAME) ?></h2>
                <p class="showcase-tag">Corporate Workforce Portal</p>
            </div>
        </div>

        <div class="showcase-copy">
            <h1><?= e(APP_NAME) ?></h1>
            <p>
                A centralized corporate platform for managing employee records, tracking daily attendance,
                assigning operational tasks, and monitoring real-time task progress.
            </p>
        </div>

        <div class="showcase-features">
            <div class="showcase-feature-item">
                <span class="feature-dot"></span>
                <span>Role-Based Admin, Team Leader &amp; Employee Portals</span>
            </div>
            <div class="showcase-feature-item">
                <span class="feature-dot"></span>
                <span>Daily Check-In / Check-Out &amp; Attendance Logs</span>
            </div>
            <div class="showcase-feature-item">
                <span class="feature-dot"></span>
                <span>Task Assignment, Deadlines &amp; Progress Review</span>
            </div>
        </div>
    </div>

    <div class="auth-card-wrapper">
        <div class="auth-card">
            <div class="auth-card-top">
                <div class="auth-card-header">
                    <h2>Welcome Back</h2>
                    <p>Select your portal and sign in to continue.</p>
                </div>
                <button type="button" class="theme-toggle-btn" id="guestThemeToggle" aria-label="Toggle Dark or Light Mode" title="Toggle Theme"></button>
            </div>

            <!-- Separate Employee, Team Leader & Admin Portal Tabs -->
            <div class="portal-tabs" role="tablist" aria-label="Login Portal">
                <button type="button" class="portal-tab active" data-portal="employee" role="tab" aria-selected="true">
                    Employee
                </button>
                <button type="button" class="portal-tab" data-portal="team_leader" role="tab" aria-selected="false">
                    Team Leader
                </button>
                <button type="button" class="portal-tab" data-portal="admin" role="tab" aria-selected="false">
                    Admin
                </button>
            </div>

            <?php if ($loggedOut): ?>
                <div class="alert alert-success" id="logoutNotice">
                    You have signed out safely.
                </div>
            <?php endif; ?>

            <div class="alert alert-danger" id="loginError" hidden></div>

            <form id="loginForm" novalidate>
                <input type="hidden" id="loginRole" name="role" value="employee">

                <div class="form-group">
                    <label for="loginEmail" class="form-label">Work Email Address</label>
                    <input type="email" id="loginEmail" name="email" class="form-control"
                           placeholder="name@company.com" autocomplete="email" required>
                </div>

                <div class="form-group">
                    <div class="label-row">
                        <label for="loginPassword" class="form-label">Password</label>
                        <a href="<?= e(url('forgot-password.php')) ?>" class="label-link">Forgot Password?</a>
                    </div>
                    <div class="password-input-wrap">
                        <input type="password" id="loginPassword" name="password" class="form-control"
                               placeholder="Enter your password" autocomplete="current-password" required>
                        <button type="button" class="password-toggle" id="togglePasswordBtn" aria-label="Show password">
                            Show
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="loginSubmitBtn">
                    Sign In as Employee
                </button>
            </form>

            <div class="auth-links-footer">
                <span>New Employee or Team Leader?</span>
                <a href="<?= e(url('register.php')) ?>">Register Here</a>
            </div>

            <div class="demo-credentials">
                <div class="demo-title">Demo Access (Click to Autofill)</div>
                <div class="demo-actions">
                    <button type="button" class="btn btn-sm btn-outline" id="fillEmployeeDemo">
                        Employee Demo
                    </button>
                    <button type="button" class="btn btn-sm btn-outline" id="fillLeaderDemo">
                        Team Leader Demo
                    </button>
                    <button type="button" class="btn btn-sm btn-outline" id="fillAdminDemo">
                        Admin Demo
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<script src="<?= e(url('assets/js/auth.js')) ?>"></script>
</body>
</html>
