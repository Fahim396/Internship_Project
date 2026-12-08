<?php
require_once __DIR__ . '/../includes/layout.php';
$leader = require_role('team_leader');
render_app_header('My Team Members', 'team-members', $leader);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">My Team Members</h2>
        <p class="page-subheading">View employees assigned to your supervision, check daily status, and assign tasks.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('team-leader/assign-task.php')) ?>" class="btn btn-primary">+ Assign Team Task</a>
    </div>
</div>

<div class="card" id="tlMembersPageRoot">
    <div class="card-header toolbar-wrap">
        <div class="filter-bar">
            <input type="text" id="tlMemSearchInput" class="form-control" placeholder="Search team member...">
            <select id="tlMemDeptFilter" class="form-control">
                <option value="">All Departments</option>
            </select>
            <button type="button" class="btn btn-secondary" id="tlMemResetBtn">Reset</button>
        </div>
        <div class="toolbar-meta" id="tlMemTotalLabel">0 members</div>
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
                        <th>Today's Attendance</th>
                        <th>Open Tasks</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="tlMembersTableBody">
                    <tr><td colspan="8" class="text-center text-muted">Loading team members...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-footer pagination-bar" id="tlMembersPagination"></div>
</div>

<?php render_app_footer(['assets/js/team-leader.js']); ?>
