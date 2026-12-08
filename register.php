<?php
/**
 * Public Registration Page (Employee & Team Leader Self-Registration)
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
    <title>Register | <?= e(APP_NAME) ?></title>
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
            <h1>Join Your Organization Workspace</h1>
            <p>
                Submit a registration request as an Employee or Team Leader. After administrator approval,
                you will receive a secure link to create your password and activate your account.
            </p>
        </div>

        <div class="showcase-features">
            <div class="showcase-feature-item">
                <span class="feature-dot"></span>
                <span>1. Submit Registration Details</span>
            </div>
            <div class="showcase-feature-item">
                <span class="feature-dot"></span>
                <span>2. Administrator Review &amp; Approval</span>
            </div>
            <div class="showcase-feature-item">
                <span class="feature-dot"></span>
                <span>3. Set Password via Secure Email Link</span>
            </div>
        </div>
    </div>

    <div class="auth-card-wrapper">
        <div class="auth-card">
            <div class="auth-card-top">
                <div class="auth-card-header">
                    <h2>Create Account</h2>
                    <p>Register as an Employee or Team Leader.</p>
                </div>
                <button type="button" class="theme-toggle-btn" id="guestThemeToggle" aria-label="Toggle Dark or Light Mode" title="Toggle Theme"></button>
            </div>

            <div class="alert alert-danger" id="registerError" hidden></div>
            <div class="alert alert-success" id="registerSuccess" hidden></div>

            <form id="registerForm" novalidate>
                <div class="form-group">
                    <label for="regRole" class="form-label">Role <span class="required">*</span></label>
                    <select id="regRole" name="role" class="form-control" required>
                        <option value="employee">Employee</option>
                        <option value="team_leader">Team Leader / Supervisor</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="regFullName" class="form-label">Full Name <span class="required">*</span></label>
                    <input type="text" id="regFullName" name="full_name" class="form-control"
                           placeholder="e.g., Nadia Karim" required>
                </div>

                <div class="form-group">
                    <label for="regEmail" class="form-label">Email Address <span class="required">*</span></label>
                    <input type="email" id="regEmail" name="email" class="form-control"
                           placeholder="name@company.com" required>
                </div>

                <div class="form-group">
                    <label for="regPhone" class="form-label">Phone Number <span class="required">*</span></label>
                    <input type="text" id="regPhone" name="phone" class="form-control"
                           placeholder="+880 1711-000000" required>
                </div>

                <div class="form-group">
                    <label for="regDesignation" class="form-label">Designation <span class="required">*</span></label>
                    <input type="text" id="regDesignation" name="designation" class="form-control"
                           placeholder="e.g., Software Engineer" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="registerSubmitBtn">
                    Submit Registration Request
                </button>
            </form>

            <div class="auth-links-footer">
                <span>Already have an active account?</span>
                <a href="<?= e(url('login.php')) ?>">Back to Sign In</a>
            </div>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<script src="<?= e(url('assets/js/auth.js')) ?>"></script>
</body>
</html>
