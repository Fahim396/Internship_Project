<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_role('admin');
render_app_header('Account Management', 'accounts', $admin);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Account Management &amp; Approvals</h2>
        <p class="page-subheading">Review registration requests, block or reactivate accounts, and monitor statuses while preserving all work history.</p>
    </div>
</div>

<div id="accountsPageRoot">
    <!-- Status KPI Cards -->
    <section class="stats-grid stats-grid-4 mb-20">
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Pending</span>
                <span class="stat-value text-warning" id="accPendingCount">--</span>
                <span class="stat-meta" id="accAwaitingApprovalMeta">Awaiting review / setup</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Active</span>
                <span class="stat-value text-success" id="accActiveCount">--</span>
                <span class="stat-meta">Can sign in</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Blocked</span>
                <span class="stat-value text-danger" id="accBlockedCount">--</span>
                <span class="stat-meta">Access suspended</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Rejected</span>
                <span class="stat-value text-muted" id="accRejectedCount">--</span>
                <span class="stat-meta">Declined requests</span>
            </div>
        </div>
    </section>

    <div class="card">
        <div class="card-header toolbar-wrap">
            <div class="filter-bar">
                <input type="text" id="accSearchInput" class="form-control"
                       placeholder="Search by name, email, or ID...">
                <select id="accRoleFilter" class="form-control">
                    <option value="">All Roles</option>
                    <option value="employee">Employee</option>
                    <option value="team_leader">Team Leader</option>
                </select>
                <select id="accStatusFilter" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="Active">Active</option>
                    <option value="Blocked">Blocked</option>
                    <option value="Rejected">Rejected</option>
                </select>
                <button type="button" class="btn btn-secondary" id="accResetBtn">Reset</button>
            </div>
            <div class="toolbar-meta" id="accTotalLabel">0 accounts</div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role &amp; Code</th>
                            <th>Designation &amp; Dept</th>
                            <th>Status</th>
                            <th>Registered</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="accountsTableBody">
                        <tr><td colspan="6" class="text-center text-muted">Loading accounts...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer pagination-bar" id="accountsPagination"></div>
    </div>
</div>

<!-- Approve Registration Modal -->
<div class="modal-backdrop" id="approveAccountModal" hidden>
    <div class="modal-dialog modal-sm" role="dialog" aria-modal="true" aria-labelledby="approveModalTitle">
        <div class="modal-header">
            <h3 class="modal-title" id="approveModalTitle">Approve Registration</h3>
            <button type="button" class="modal-close" data-close-approve>&times;</button>
        </div>
        <form id="approveAccountForm">
            <div class="modal-body">
                <input type="hidden" id="approveUserId">
                <input type="hidden" id="approveUserRole">
                <p id="approveUserSummary" class="mb-16"></p>

                <div class="form-group">
                    <label for="approveCode" class="form-label">Employee / Leader ID (Optional)</label>
                    <input type="text" id="approveCode" class="form-control" placeholder="Auto-generated if blank">
                </div>

                <div class="form-group">
                    <label for="approveDepartment" class="form-label">Department</label>
                    <input type="text" id="approveDepartment" class="form-control" value="General" required>
                </div>

                <div class="form-group" id="approveTeamLeaderWrap" hidden>
                    <label for="approveTeamLeaderId" class="form-label">Assign Team Leader (Optional)</label>
                    <select id="approveTeamLeaderId" class="form-control">
                        <option value="">Unassigned</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-approve>Cancel</button>
                <button type="submit" class="btn btn-success" id="confirmApproveBtn">Approve &amp; Send Email</button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Registration Modal -->
<div class="modal-backdrop" id="rejectAccountModal" hidden>
    <div class="modal-dialog modal-sm" role="dialog" aria-modal="true" aria-labelledby="rejectModalTitle">
        <div class="modal-header">
            <h3 class="modal-title" id="rejectModalTitle">Reject Registration</h3>
            <button type="button" class="modal-close" data-close-reject>&times;</button>
        </div>
        <form id="rejectAccountForm">
            <div class="modal-body">
                <input type="hidden" id="rejectUserId">
                <p id="rejectUserSummary" class="mb-12"></p>
                <div class="form-group">
                    <label for="rejectReason" class="form-label">Reason (Optional)</label>
                    <textarea id="rejectReason" class="form-control" rows="3" placeholder="Reason for rejection..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-reject>Cancel</button>
                <button type="submit" class="btn btn-danger" id="confirmRejectBtn">Reject Request</button>
            </div>
        </form>
    </div>
</div>

<!-- Local Setup Link Preview Modal (shown when SMTP is not configured) -->
<div class="modal-backdrop" id="setupLinkModal" hidden>
    <div class="modal-dialog modal-lg" role="dialog" aria-modal="true" aria-labelledby="setupLinkModalTitle">
        <div class="modal-header">
            <h3 class="modal-title" id="setupLinkModalTitle">Password Setup Link Ready</h3>
            <button type="button" class="modal-close" data-close-setup-link>&times;</button>
        </div>
        <div class="modal-body">
            <p class="mb-12">SMTP is not configured in this local environment, so the outgoing email was logged to <code>storage/mail_outbox.log</code>. You can copy or open the single-use setup link below:</p>
            <input type="text" id="setupLinkInput" class="form-control" readonly>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-close-setup-link>Close</button>
            <button type="button" class="btn btn-primary" id="copySetupLinkBtn">Copy Link</button>
        </div>
    </div>
</div>

<?php render_app_footer(['assets/js/admin.js']); ?>
