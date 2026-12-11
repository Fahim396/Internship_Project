<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_role('admin');
render_app_header('Add Employee', 'add-employee', $admin);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Add New Employee</h2>
        <p class="page-subheading">Create an employee profile and login credentials.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('admin/employees.php')) ?>" class="btn btn-secondary">Back to Employees</a>
    </div>
</div>

<div class="card form-card-lg" id="addEmployeePageRoot">
    <div class="card-header">
        <h3 class="card-title">Employee Details &amp; Account Setup</h3>
    </div>
    <div class="card-body">
        <form id="addEmployeeForm" autocomplete="off" novalidate>
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="employeeCode" class="form-label">Employee ID <span class="required">*</span></label>
                    <input type="text" id="employeeCode" name="employee_code" class="form-control"
                           placeholder="e.g., EMP-1006" required>
                </div>

                <div class="form-group">
                    <label for="fullName" class="form-label">Full Name <span class="required">*</span></label>
                    <input type="text" id="fullName" name="full_name" class="form-control"
                           placeholder="e.g., Sarah Rahman" required>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Work Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="sarah@company.com" autocomplete="off" required>
                </div>

                <div class="form-group">
                    <label for="phone" class="form-label">Phone Number <span class="required">*</span></label>
                    <input type="text" id="phone" name="phone" class="form-control"
                           placeholder="+880 1711-000000" required>
                </div>

                <div class="form-group">
                    <label for="designation" class="form-label">Designation <span class="required">*</span></label>
                    <input type="text" id="designation" name="designation" class="form-control"
                           placeholder="e.g., Software Engineer" required>
                </div>

                <div class="form-group">
                    <label for="department" class="form-label">Department <span class="required">*</span></label>
                    <select id="department" name="department" class="form-control" autocomplete="off" required>
                        <option value="">Select Department</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="joiningDate" class="form-label">Joining Date <span class="required">*</span></label>
                    <input type="date" id="joiningDate" name="joining_date" class="form-control"
                           value="<?= e(date('Y-m-d')) ?>" required>
                </div>

                <div class="form-group">
                    <label for="teamLeaderId" class="form-label">Assign Team Leader</label>
                    <select id="teamLeaderId" name="team_leader_id" class="form-control">
                        <option value="">Unassigned (Optional)</option>
                    </select>
                </div>

                <div class="form-group form-span-2">
                    <label for="password" class="form-label">Initial Login Password <span class="required">*</span></label>
                    <input type="password" id="password" name="employee_initial_password" class="form-control"
                           placeholder="Minimum 6 characters" minlength="6" autocomplete="new-password"
                           value="" readonly onfocus="this.removeAttribute('readonly');" required>
                </div>
            </div>

            <div class="form-actions">
                <a href="<?= e(url('admin/employees.php')) ?>" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary" id="saveEmployeeBtn">Save Employee</button>
            </div>
        </form>
    </div>
</div>

<?php render_app_footer(['assets/js/admin.js']); ?>
