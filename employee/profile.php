<?php
require_once __DIR__ . '/../includes/layout.php';
$user = require_role('employee');
render_app_header('My Profile', 'profile', $user);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">My Profile</h2>
        <p class="page-subheading">View your employment details and update your permitted personal information.</p>
    </div>
</div>

<div class="grid-2" id="employeeProfileRoot">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Employment Record</h3>
        </div>
        <div class="card-body">
            <div class="profile-hero mb-16">
                <div class="profile-avatar-lg"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></div>
                <div>
                    <h4 class="profile-name" id="empProfileSummaryName"><?= e($user['full_name']) ?></h4>
                    <span class="badge badge-info"><?= e($user['employee_code']) ?></span>
                </div>
            </div>
            <dl class="detail-list">
                <div class="detail-row">
                    <dt>Employee ID</dt>
                    <dd><?= e($user['employee_code']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Email Address</dt>
                    <dd><?= e($user['email']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Designation</dt>
                    <dd><?= e($user['designation']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Department</dt>
                    <dd><?= e($user['department']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Team Leader</dt>
                    <dd><?= e($user['assigned_team_leader_name'] ?: 'Unassigned') ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Joining Date</dt>
                    <dd><?= e($user['joining_date']) ?></dd>
                </div>
            </dl>
            <p class="form-hint mt-16">Organization details (ID, Email, Designation, Department) are managed by Admin.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Update Permitted Information</h3>
        </div>
        <div class="card-body">
            <form id="employeeProfileForm" novalidate>
                <div class="form-group">
                    <label for="empProfileFullName" class="form-label">Full Name <span class="required">*</span></label>
                    <input type="text" id="empProfileFullName" class="form-control" value="<?= e($user['full_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="empProfilePhone" class="form-label">Phone Number <span class="required">*</span></label>
                    <input type="text" id="empProfilePhone" class="form-control" value="<?= e($user['phone'] ?? '') ?>" required>
                </div>

                <hr class="divider">
                <p class="form-hint mb-12">Change password (leave blank to keep current password).</p>

                <div class="form-group">
                    <label for="empCurrentPassword" class="form-label">Current Password</label>
                    <input type="password" id="empCurrentPassword" class="form-control" autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label for="empNewPassword" class="form-label">New Password</label>
                    <input type="password" id="empNewPassword" class="form-control" minlength="8" placeholder="Minimum 8 characters" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="empConfirmPassword" class="form-label">Confirm New Password</label>
                    <input type="password" id="empConfirmPassword" class="form-control" minlength="8" autocomplete="new-password">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="saveEmpProfileBtn">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php render_app_footer(['assets/js/employee.js']); ?>
