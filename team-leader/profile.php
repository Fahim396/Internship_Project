<?php
require_once __DIR__ . '/../includes/layout.php';
$leader = require_role('team_leader');
render_app_header('Team Leader Profile', 'profile', $leader);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Team Leader Profile</h2>
        <p class="page-subheading">View your supervisor record and update your contact info or password.</p>
    </div>
</div>

<div class="grid-2" id="tlProfileRoot">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Supervisor Record</h3>
        </div>
        <div class="card-body">
            <div class="profile-hero mb-16">
                <div class="profile-avatar-lg"><?= e(strtoupper(substr($leader['full_name'], 0, 1))) ?></div>
                <div>
                    <h4 class="profile-name" id="tlProfileSummaryName"><?= e($leader['full_name']) ?></h4>
                    <span class="badge badge-warning"><?= e($leader['leader_code'] ?: 'Team Leader') ?></span>
                </div>
            </div>
            <dl class="detail-list">
                <div class="detail-row">
                    <dt>Leader ID</dt>
                    <dd><?= e($leader['leader_code'] ?: '--') ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Email Address</dt>
                    <dd><?= e($leader['email']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Phone Number</dt>
                    <dd id="tlProfileSummaryPhone"><?= e($leader['phone'] ?: 'Not set') ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Designation</dt>
                    <dd><?= e($leader['effective_designation'] ?: 'Team Leader') ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Department</dt>
                    <dd><?= e($leader['effective_department'] ?: '--') ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Joining Date</dt>
                    <dd><?= e($leader['effective_joining_date'] ?: '--') ?></dd>
                </div>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Update Profile &amp; Password</h3>
        </div>
        <div class="card-body">
            <form id="tlProfileForm" novalidate>
                <div class="form-group">
                    <label for="tlProfileFullName" class="form-label">Full Name <span class="required">*</span></label>
                    <input type="text" id="tlProfileFullName" class="form-control" value="<?= e($leader['full_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="tlProfilePhone" class="form-label">Phone Number <span class="required">*</span></label>
                    <input type="text" id="tlProfilePhone" class="form-control" value="<?= e($leader['phone'] ?? '') ?>" required>
                </div>

                <hr class="divider">
                <p class="form-hint mb-12">Leave password fields blank unless changing your password.</p>

                <div class="form-group">
                    <label for="tlCurrentPassword" class="form-label">Current Password</label>
                    <input type="password" id="tlCurrentPassword" class="form-control" autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label for="tlNewPassword" class="form-label">New Password</label>
                    <input type="password" id="tlNewPassword" class="form-control" minlength="8" placeholder="Minimum 8 characters" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="tlConfirmPassword" class="form-label">Confirm New Password</label>
                    <input type="password" id="tlConfirmPassword" class="form-control" minlength="8" autocomplete="new-password">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="saveTlProfileBtn">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php render_app_footer(['assets/js/team-leader.js']); ?>
