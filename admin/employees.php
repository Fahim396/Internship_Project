<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_role('admin');
render_app_header('Employee Management', 'employees', $admin);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Employee Directory</h2>
        <p class="page-subheading">View, search, filter, edit, and manage all organization employees.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('admin/add-employee.php')) ?>" class="btn btn-primary">+ Add New Employee</a>
    </div>
</div>

<div class="card" id="employeesPageRoot">
    <div class="card-header toolbar-wrap">
        <div class="filter-bar">
            <input type="text" id="empSearchInput" class="form-control"
                   placeholder="Search by ID, name, email, phone, or designation...">
            <select id="empDepartmentFilter" class="form-control">
                <option value="">All Departments</option>
            </select>
            <select id="empTeamLeaderFilter" class="form-control">
                <option value="">All Team Leaders</option>
                <option value="unassigned">Unassigned</option>
            </select>
            <button type="button" class="btn btn-secondary" id="empResetFilterBtn">Reset</button>
        </div>
        <div class="toolbar-meta" id="empTotalLabel">0 employees</div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Full Name</th>
                        <th>Email &amp; Phone</th>
                        <th>Designation</th>
                        <th>Department</th>
                        <th>Team Leader</th>
                        <th>Joining Date</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="employeesTableBody">
                    <tr><td colspan="9" class="text-center text-muted">Loading employees...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-footer pagination-bar" id="employeesPagination"></div>
</div>

<?php render_app_footer(['assets/js/admin.js']); ?>
