<?php
require_once __DIR__ . '/../includes/layout.php';
$leader = require_role('team_leader');
render_app_header('Team Leader Dashboard', 'dashboard', $leader);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Team Supervision Overview</h2>
        <p class="page-subheading">Monitor your assigned team's daily attendance, task progress, and recent activities.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('team-leader/team-members.php')) ?>" class="btn btn-secondary">View My Team</a>
        <a href="<?= e(url('team-leader/assign-task.php')) ?>" class="btn btn-primary">+ Assign Team Task</a>
    </div>
</div>

<div id="tlDashboardRoot">
    <!-- Team Attendance & Member KPIs -->
    <section class="stats-grid stats-grid-4">
        <div class="stat-card">
            <div class="stat-icon stat-icon-blue"><?= nav_icon('employees') ?></div>
            <div class="stat-info">
                <span class="stat-label">Assigned Team Members</span>
                <span class="stat-value" id="tlTotalMembers">--</span>
                <span class="stat-meta">Direct reports</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-icon-green"><?= nav_icon('attendance') ?></div>
            <div class="stat-info">
                <span class="stat-label">Present Today</span>
                <span class="stat-value" id="tlPresentToday">--</span>
                <span class="stat-meta" id="tlLateBreakdown">On-time &amp; Late</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-icon-red"><?= nav_icon('attendance') ?></div>
            <div class="stat-info">
                <span class="stat-label">Absent Today</span>
                <span class="stat-value" id="tlAbsentToday">--</span>
                <span class="stat-meta">Not checked in today</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-icon-indigo"><?= nav_icon('tasks') ?></div>
            <div class="stat-info">
                <span class="stat-label">Total Team Tasks</span>
                <span class="stat-value" id="tlTotalTasks">--</span>
                <span class="stat-meta" id="tlOverdueMeta">Team &amp; assigned tasks</span>
            </div>
        </div>
    </section>

    <!-- Task Progress Breakdown KPIs -->
    <section class="stats-grid stats-grid-3 mt-16">
        <div class="stat-card">
            <div class="stat-icon stat-icon-amber"><?= nav_icon('update-status') ?></div>
            <div class="stat-info">
                <span class="stat-label">Pending Tasks</span>
                <span class="stat-value" id="tlPendingTasks">--</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon-blue"><?= nav_icon('monitoring') ?></div>
            <div class="stat-info">
                <span class="stat-label">In Progress Tasks</span>
                <span class="stat-value" id="tlInProgressTasks">--</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon-emerald"><?= nav_icon('tasks') ?></div>
            <div class="stat-info">
                <span class="stat-label">Completed Tasks</span>
                <span class="stat-value" id="tlCompletedTasks">--</span>
            </div>
        </div>
    </section>

    <section class="grid-2 mt-24">
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Recent Team Task Activities</h3>
                    <p class="card-subtitle">Latest check-ins and task updates in your team</p>
                </div>
                <a href="<?= e(url('team-leader/attendance.php')) ?>" class="btn btn-sm btn-outline">Team Attendance</a>
            </div>
            <div class="card-body">
                <ul class="activity-list" id="tlRecentActivitiesList">
                    <li class="text-muted">Loading team activities...</li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Recent Team Tasks</h3>
                    <p class="card-subtitle">Current task statuses and upcoming deadlines</p>
                </div>
                <a href="<?= e(url('team-leader/tasks.php')) ?>" class="btn btn-sm btn-outline">Monitor All</a>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Task</th>
                            <th>Assignee</th>
                            <th>Priority</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="tlRecentTasksBody">
                        <tr><td colspan="4" class="text-center text-muted">Loading tasks...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<?php render_app_footer(['assets/js/team-leader.js']); ?>
