<?php
require_once __DIR__ . '/../includes/layout.php';
$user = require_role('employee');
render_app_header('Employee Dashboard', 'dashboard', $user);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Welcome, <?= e($user['full_name']) ?></h2>
        <p class="page-subheading">Track your daily attendance and stay on top of your assigned tasks.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('employee/attendance.php')) ?>" class="btn btn-secondary">My Attendance</a>
        <a href="<?= e(url('employee/tasks.php')) ?>" class="btn btn-primary">View My Tasks</a>
    </div>
</div>

<div id="employeeDashboardRoot">
    <!-- KPI Cards -->
    <section class="stats-grid stats-grid-4">
        <div class="stat-card">
            <div class="stat-icon stat-icon-green"><?= nav_icon('attendance') ?></div>
            <div class="stat-info">
                <span class="stat-label">Today's Attendance</span>
                <span class="stat-value stat-value-sm" id="empTodayStatus">--</span>
                <span class="stat-meta" id="empTodayTimes">Checking status...</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-icon-indigo"><?= nav_icon('tasks') ?></div>
            <div class="stat-info">
                <span class="stat-label">Total Assigned Tasks</span>
                <span class="stat-value" id="empTotalTasks">--</span>
                <span class="stat-meta" id="empInProgressMeta">All tasks</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-icon-amber"><?= nav_icon('update-status') ?></div>
            <div class="stat-info">
                <span class="stat-label">Pending Tasks</span>
                <span class="stat-value" id="empPendingTasks">--</span>
                <span class="stat-meta">Needs your attention</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-icon-emerald"><?= nav_icon('monitoring') ?></div>
            <div class="stat-info">
                <span class="stat-label">Completed Tasks</span>
                <span class="stat-value" id="empCompletedTasks">--</span>
                <span class="stat-meta">Finished deliverables</span>
            </div>
        </div>
    </section>

    <section class="grid-2 mt-24">
        <!-- Personal Information Card -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Personal Information</h3>
                <a href="<?= e(url('employee/profile.php')) ?>" class="btn btn-sm btn-outline">Edit Profile</a>
            </div>
            <div class="card-body">
                <div class="profile-hero mb-16">
                    <div class="profile-avatar-lg"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></div>
                    <div>
                        <h4 class="profile-name" id="dashEmpName"><?= e($user['full_name']) ?></h4>
                        <span class="badge badge-info" id="dashEmpCode"><?= e($user['employee_code']) ?></span>
                    </div>
                </div>
                <dl class="detail-list">
                    <div class="detail-row">
                        <dt>Designation</dt>
                        <dd id="dashEmpDesignation"><?= e($user['designation']) ?></dd>
                    </div>
                    <div class="detail-row">
                        <dt>Department</dt>
                        <dd id="dashEmpDepartment"><?= e($user['department']) ?></dd>
                    </div>
                    <div class="detail-row">
                        <dt>Email</dt>
                        <dd id="dashEmpEmail"><?= e($user['email']) ?></dd>
                    </div>
                    <div class="detail-row">
                        <dt>Phone</dt>
                        <dd id="dashEmpPhone"><?= e($user['phone']) ?></dd>
                    </div>
                    <div class="detail-row">
                        <dt>Joining Date</dt>
                        <dd id="dashEmpJoining"><?= e($user['joining_date']) ?></dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- Quick Daily Attendance Widget -->
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Daily Attendance Action</h3>
                    <p class="card-subtitle">Mark your check-in and check-out for today</p>
                </div>
                <span class="badge badge-neutral" id="dashClockDisplay">--:--:--</span>
            </div>
            <div class="card-body attendance-widget">
                <div class="attendance-times-box">
                    <div>
                        <span class="att-time-label">Check-In Time</span>
                        <strong class="att-time-val" id="dashCheckInVal">--:--</strong>
                    </div>
                    <div>
                        <span class="att-time-label">Check-Out Time</span>
                        <strong class="att-time-val" id="dashCheckOutVal">--:--</strong>
                    </div>
                </div>
                <div class="attendance-btn-row mt-20">
                    <button type="button" class="btn btn-success" id="dashCheckInBtn">Check In Now</button>
                    <button type="button" class="btn btn-primary" id="dashCheckOutBtn">Check Out Now</button>
                </div>
                <p class="form-hint mt-12">Check-ins recorded after 09:30 AM are automatically marked as Late.</p>
            </div>
        </div>
    </section>

    <!-- Recent Assigned Tasks -->
    <section class="card mt-24">
        <div class="card-header">
            <div>
                <h3 class="card-title">Recent Assigned Tasks</h3>
                <p class="card-subtitle">Your upcoming deliverables and current progress</p>
            </div>
            <a href="<?= e(url('employee/tasks.php')) ?>" class="btn btn-sm btn-outline">View All Tasks</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Task Title</th>
                            <th>Priority</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="empRecentTasksBody">
                        <tr><td colspan="5" class="text-center text-muted">Loading assigned tasks...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<?php render_app_footer(['assets/js/employee.js']); ?>
