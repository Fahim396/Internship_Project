<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_role('admin');
render_app_header('Admin Profile', 'profile', $admin);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Admin Profile</h2>
        <p class="page-subheading">Manage your administrator account information and security password.</p>
    </div>
</div>

<div class="grid-2" id="adminProfileRoot">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Account Summary</h3>
        </div>
        <div class="card-body">
            <div class="profile-hero">
                <div class="profile-avatar-lg"><?= e(strtoupper(substr($admin['full_name'], 0, 1))) ?></div>
                <div>
                    <h4 class="profile-name" id="adminSummaryName"><?= e($admin['full_name']) ?></h4>
                    <span class="badge badge-primary">System Administrator</span>
                </div>
            </div>
            <dl class="detail-list mt-20">
                <div class="detail-row">
                    <dt>Email Address</dt>
                    <dd id="adminSummaryEmail"><?= e($admin['email']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Phone Number</dt>
                    <dd id="adminSummaryPhone"><?= e($admin['phone'] ?: 'Not set') ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Access Level</dt>
                    <dd>Full System Control</dd>
                </div>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Update Profile &amp; Password</h3>
        </div>
        <div class="card-body">
            <form id="adminProfileForm" novalidate>
                <div class="form-group">
                    <label for="adminFullName" class="form-label">Full Name <span class="required">*</span></label>
                    <input type="text" id="adminFullName" class="form-control" value="<?= e($admin['full_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="adminEmail" class="form-label">Email Address <span class="required">*</span></label>
                    <input type="email" id="adminEmail" class="form-control" value="<?= e($admin['email']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="adminPhone" class="form-label">Phone Number</label>
                    <input type="text" id="adminPhone" class="form-control" value="<?= e($admin['phone'] ?? '') ?>">
                </div>

                <hr class="divider">
                <p class="form-hint mb-12">Leave password fields blank unless changing your password.</p>

                <div class="form-group">
                    <label for="adminCurrentPassword" class="form-label">Current Password</label>
                    <input type="password" id="adminCurrentPassword" class="form-control" autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label for="adminNewPassword" class="form-label">New Password</label>
                    <input type="password" id="adminNewPassword" class="form-control" minlength="8" placeholder="Minimum 8 characters" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="adminConfirmPassword" class="form-label">Confirm New Password</label>
                    <input type="password" id="adminConfirmPassword" class="form-control" minlength="8" autocomplete="new-password">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="saveAdminProfileBtn">Update Profile</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php render_app_footer(['assets/js/admin.js']); ?>
