<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_role('admin');
render_app_header('Team Leader Management', 'team-leaders', $admin);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Team Leader / Supervisor Management</h2>
        <p class="page-subheading">Create Team Leader accounts, manage access status, and assign employees to teams.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary" id="openAddLeaderModalBtn">+ Add Team Leader</button>
    </div>
</div>

<div class="card" id="teamLeadersPageRoot">
    <div class="card-header toolbar-wrap">
        <div class="filter-bar">
            <input type="text" id="tlSearchInput" class="form-control"
                   placeholder="Search by ID, name, email, or designation...">
            <select id="tlDepartmentFilter" class="form-control">
                <option value="">All Departments</option>
            </select>
            <button type="button" class="btn btn-secondary" id="tlResetFilterBtn">Reset</button>
        </div>
        <div class="toolbar-meta" id="tlTotalLabel">0 team leaders</div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Leader ID</th>
                        <th>Full Name</th>
                        <th>Email &amp; Phone</th>
                        <th>Designation</th>
                        <th>Department</th>
                        <th>Team Size</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="teamLeadersTableBody">
                    <tr><td colspan="8" class="text-center text-muted">Loading team leaders...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-footer pagination-bar" id="teamLeadersPagination"></div>
</div>

<!-- Add / Edit Team Leader Modal -->
<div class="modal-backdrop" id="leaderFormModal" hidden>
    <div class="modal-dialog modal-lg" role="dialog" aria-modal="true" aria-labelledby="leaderModalTitle">
        <div class="modal-header">
            <h3 class="modal-title" id="leaderModalTitle">Add Team Leader</h3>
            <button type="button" class="modal-close" data-close-leader-modal aria-label="Close">&times;</button>
        </div>
        <form id="leaderForm" novalidate>
            <div class="modal-body">
                <input type="hidden" id="tlRecordId" value="">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="tlCode" class="form-label">Leader ID <span class="required">*</span></label>
                        <input type="text" id="tlCode" class="form-control" placeholder="e.g., TL-1003" required>
                    </div>
                    <div class="form-group">
                        <label for="tlFullName" class="form-label">Full Name <span class="required">*</span></label>
                        <input type="text" id="tlFullName" class="form-control" placeholder="e.g., Karim Uddin" required>
                    </div>
                    <div class="form-group">
                        <label for="tlEmail" class="form-label">Work Email <span class="required">*</span></label>
                        <input type="email" id="tlEmail" class="form-control" placeholder="karim.leader@company.com" required>
                    </div>
                    <div class="form-group">
                        <label for="tlPhone" class="form-label">Phone Number <span class="required">*</span></label>
                        <input type="text" id="tlPhone" class="form-control" placeholder="+880 1712-000000" required>
                    </div>
                    <div class="form-group">
                        <label for="tlDesignation" class="form-label">Designation <span class="required">*</span></label>
                        <input type="text" id="tlDesignation" class="form-control" placeholder="e.g., Team Supervisor" required>
                    </div>
                    <div class="form-group">
                        <label for="tlDepartment" class="form-label">Department <span class="required">*</span></label>
                        <input type="text" id="tlDepartment" class="form-control" placeholder="e.g., Engineering" required>
                    </div>
                    <div class="form-group">
                        <label for="tlJoiningDate" class="form-label">Joining Date <span class="required">*</span></label>
                        <input type="date" id="tlJoiningDate" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="form-group" id="tlStatusGroup" hidden>
                        <label for="tlIsActive" class="form-label">Account Status</label>
                        <select id="tlIsActive" class="form-control">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div class="form-group form-span-2">
                        <label for="tlPassword" class="form-label" id="tlPasswordLabel">Initial Password <span class="required">*</span></label>
                        <input type="password" id="tlPassword" class="form-control" placeholder="Minimum 6 characters">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-leader-modal>Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveLeaderBtn">Save Team Leader</button>
            </div>
        </form>
    </div>
</div>

<!-- Assign Team Members Modal -->
<div class="modal-backdrop" id="assignTeamModal" hidden>
    <div class="modal-dialog modal-lg" role="dialog" aria-modal="true" aria-labelledby="assignTeamModalTitle">
        <div class="modal-header">
            <h3 class="modal-title" id="assignTeamModalTitle">Assign Team Members</h3>
            <button type="button" class="modal-close" data-close-team-modal aria-label="Close">&times;</button>
        </div>
        <form id="assignTeamForm">
            <div class="modal-body">
                <input type="hidden" id="assignTeamLeaderId" value="">
                <p class="form-hint mb-12" id="assignTeamSubtitle">Select employees to supervise:</p>
                <div class="team-checklist" id="assignTeamChecklist">
                    Loading employees...
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-team-modal>Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveTeamMembersBtn">Save Team Assignments</button>
            </div>
        </form>
    </div>
</div>

<?php render_app_footer(['assets/js/admin.js']); ?>
