<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_role('admin');
$employeeId = (int) ($_GET['id'] ?? 0);
render_app_header('Edit Employee', 'employees', $admin);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Edit Employee Information</h2>
        <p class="page-subheading">Update employee profile, department, role status, or reset password.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('admin/employees.php')) ?>" class="btn btn-secondary">Back to Employees</a>
    </div>
</div>

<div class="card form-card-lg" id="editEmployeePageRoot" data-employee-id="<?= e((string) $employeeId) ?>">
    <div class="card-header">
        <h3 class="card-title">Update Employee Record</h3>
    </div>
    <div class="card-body">
        <div id="editEmployeeAlert" class="alert alert-danger" hidden></div>
        <form id="editEmployeeForm" novalidate>
            <input type="hidden" id="editEmployeeId" value="<?= e((string) $employeeId) ?>">
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="editEmployeeCode" class="form-label">Employee ID <span class="required">*</span></label>
                    <input type="text" id="editEmployeeCode" name="employee_code" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="editFullName" class="form-label">Full Name <span class="required">*</span></label>
                    <input type="text" id="editFullName" name="full_name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="editEmail" class="form-label">Work Email <span class="required">*</span></label>
                    <input type="email" id="editEmail" name="email" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="editPhone" class="form-label">Phone Number <span class="required">*</span></label>
                    <input type="text" id="editPhone" name="phone" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="editDesignation" class="form-label">Designation <span class="required">*</span></label>
                    <input type="text" id="editDesignation" name="designation" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="editDepartment" class="form-label">Department <span class="required">*</span></label>
                    <input type="text" id="editDepartment" name="department" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="editJoiningDate" class="form-label">Joining Date <span class="required">*</span></label>
                    <input type="date" id="editJoiningDate" name="joining_date" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="editIsActive" class="form-label">Account Status</label>
                    <select id="editIsActive" name="is_active" class="form-control">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="editTeamLeaderId" class="form-label">Assigned Team Leader</label>
                    <select id="editTeamLeaderId" name="team_leader_id" class="form-control">
                        <option value="">Unassigned</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="editPassword" class="form-label">Reset Password (Optional)</label>
                    <input type="password" id="editPassword" name="password" class="form-control"
                           placeholder="Leave blank to keep existing password (min 6 chars)">
                </div>
            </div>

            <div class="form-actions">
                <a href="<?= e(url('admin/employees.php')) ?>" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary" id="updateEmployeeBtn">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php render_app_footer(['assets/js/admin.js']); ?>
