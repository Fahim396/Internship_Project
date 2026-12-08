<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_role('admin');
render_app_header('Admin Dashboard', 'dashboard', $admin);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Executive Overview</h2>
        <p class="page-subheading">Real-time workforce attendance, task assignments, and operational activity.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('admin/add-employee.php')) ?>" class="btn btn-secondary">+ Add Employee</a>
        <a href="<?= e(url('admin/assign-task.php')) ?>" class="btn btn-primary">+ Assign Task</a>
    </div>
</div>

<!-- KPI Stat Cards -->
<section class="stats-grid stats-grid-4" id="adminKpiGrid">
    <div class="stat-card">
        <div class="stat-icon stat-icon-blue"><?= nav_icon('employees') ?></div>
        <div class="stat-info">
            <span class="stat-label">Total Employees</span>
            <span class="stat-value" id="kpiTotalEmployees">--</span>
            <span class="stat-meta">Registered workforce</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-indigo"><?= nav_icon('employees') ?></div>
        <div class="stat-info">
            <span class="stat-label">Total Team Leaders</span>
            <span class="stat-value" id="kpiTotalTeamLeaders">--</span>
            <span class="stat-meta">Supervisors &amp; leads</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-green"><?= nav_icon('attendance') ?></div>
        <div class="stat-info">
            <span class="stat-label">Present Today</span>
            <span class="stat-value" id="kpiPresentToday">--</span>
            <span class="stat-meta" id="kpiLateBreakdown">On-time &amp; Late check-ins</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-amber"><?= nav_icon('attendance') ?></div>
        <div class="stat-info">
            <span class="stat-label">Absent Today</span>
            <span class="stat-value" id="kpiAbsentToday">--</span>
            <span class="stat-meta">Not checked in today</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-indigo"><?= nav_icon('tasks') ?></div>
        <div class="stat-info">
            <span class="stat-label">Total Assigned Tasks</span>
            <span class="stat-value" id="kpiTotalTasks">--</span>
            <span class="stat-meta" id="kpiInProgressMeta">Across all departments</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-orange"><?= nav_icon('update-status') ?></div>
        <div class="stat-info">
            <span class="stat-label">Pending Tasks</span>
            <span class="stat-value" id="kpiPendingTasks">--</span>
            <span class="stat-meta" id="kpiOverdueMeta">Awaiting action</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-emerald"><?= nav_icon('monitoring') ?></div>
        <div class="stat-info">
            <span class="stat-label">Completed Tasks</span>
            <span class="stat-value" id="kpiCompletedTasks">--</span>
            <span class="stat-meta">Successfully finished</span>
        </div>
    </div>
</section>

<!-- Task Overview Charts -->
<section class="grid-2 mt-24">
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Task Status Overview</h3>
                <p class="card-subtitle">Distribution across Pending, In Progress, and Completed</p>
            </div>
        </div>
        <div class="card-body chart-panel">
            <canvas id="taskStatusChart" width="320" height="220" aria-label="Task Status Chart"></canvas>
            <div class="chart-legend" id="taskStatusLegend"></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">7-Day Attendance &amp; Priority Overview</h3>
                <p class="card-subtitle">Daily check-ins vs task priority breakdown</p>
            </div>
        </div>
        <div class="card-body">
            <canvas id="weeklyAttendanceChart" width="460" height="220" aria-label="Weekly Attendance Chart"></canvas>
            <div class="priority-pills mt-16" id="priorityBreakdownPills"></div>
        </div>
    </div>
</section>

<!-- Registration Requests Section -->
<section class="card mt-24" id="registrationRequestsSection">
    <div class="card-header">
        <div>
            <h3 class="card-title">
                Registration Requests
                <span class="badge badge-warning" id="dashPendingReqBadge" style="margin-left:6px;">0 Pending</span>
            </h3>
            <p class="card-subtitle">Approve or reject new Employee &amp; Team Leader self-registrations</p>
        </div>
        <a href="<?= e(url('admin/accounts.php')) ?>" class="btn btn-sm btn-outline">Manage All Accounts</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Applicant</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Designation</th>
                        <th>Requested</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="dashRegRequestsBody">
                    <tr><td colspan="6" class="text-center text-muted">Loading registration requests...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- Recent Activities & Recent Tasks -->
<section class="grid-2 mt-24">
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Recent Employee Activities</h3>
                <p class="card-subtitle">Latest check-ins, check-outs, and task updates</p>
            </div>
            <a href="<?= e(url('admin/attendance.php')) ?>" class="btn btn-sm btn-outline">View Attendance</a>
        </div>
        <div class="card-body">
            <ul class="activity-list" id="recentActivitiesList">
                <li class="empty-state-inline">Loading recent activities...</li>
            </ul>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Recent Assigned Tasks</h3>
                <p class="card-subtitle">Latest tasks assigned to employees</p>
            </div>
            <a href="<?= e(url('admin/task-monitoring.php')) ?>" class="btn btn-sm btn-outline">Monitor All</a>
        </div>
        <div class="card-body table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Employee</th>
                        <th>Priority</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="recentTasksBody">
                    <tr><td colspan="4" class="text-center text-muted">Loading tasks...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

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

<!-- Local Setup Link Preview Modal -->
<div class="modal-backdrop" id="setupLinkModal" hidden>
    <div class="modal-dialog modal-lg" role="dialog" aria-modal="true" aria-labelledby="setupLinkModalTitle">
        <div class="modal-header">
            <h3 class="modal-title" id="setupLinkModalTitle">Password Setup Link Ready</h3>
            <button type="button" class="modal-close" data-close-setup-link>&times;</button>
        </div>
        <div class="modal-body">
            <p class="mb-12">SMTP is not configured in this local environment, so the outgoing email was logged to <code>storage/mail_outbox.log</code>. Copy or open the single-use setup link below:</p>
            <input type="text" id="setupLinkInput" class="form-control" readonly>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-close-setup-link>Close</button>
            <button type="button" class="btn btn-primary" id="copySetupLinkBtn">Copy Link</button>
        </div>
    </div>
</div>

<?php render_app_footer(['assets/js/charts.js', 'assets/js/admin.js']); ?>
