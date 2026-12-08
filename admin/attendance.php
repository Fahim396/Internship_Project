<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_role('admin');
$preselectEmployeeId = (int) ($_GET['employee_id'] ?? 0);
render_app_header('Attendance Management', 'attendance', $admin);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Attendance Management</h2>
        <p class="page-subheading">Monitor daily attendance status and review individual employee attendance history.</p>
    </div>
    <div class="page-actions">
        <div class="tab-pills" role="tablist">
            <button type="button" class="tab-pill active" data-att-tab="daily">Daily Records</button>
            <button type="button" class="tab-pill" data-att-tab="history">Employee History</button>
        </div>
    </div>
</div>

<div id="adminAttendanceRoot" data-preselect-employee="<?= e((string) $preselectEmployeeId) ?>">
    <!-- Daily Attendance View -->
    <div id="dailyAttendanceView">
        <section class="stats-grid stats-grid-4 mb-20">
            <div class="stat-card">
                <div class="stat-icon stat-icon-blue"><?= nav_icon('employees') ?></div>
                <div class="stat-info">
                    <span class="stat-label">Total Staff</span>
                    <span class="stat-value" id="attDailyTotal">--</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon stat-icon-green"><?= nav_icon('attendance') ?></div>
                <div class="stat-info">
                    <span class="stat-label">Present</span>
                    <span class="stat-value" id="attDailyPresent">--</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon stat-icon-amber"><?= nav_icon('update-status') ?></div>
                <div class="stat-info">
                    <span class="stat-label">Late</span>
                    <span class="stat-value" id="attDailyLate">--</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon stat-icon-red"><?= nav_icon('attendance') ?></div>
                <div class="stat-info">
                    <span class="stat-label">Absent</span>
                    <span class="stat-value" id="attDailyAbsent">--</span>
                </div>
            </div>
        </section>

        <div class="card">
            <div class="card-header toolbar-wrap">
                <div class="filter-bar">
                    <input type="date" id="attDateInput" class="form-control" value="<?= e(date('Y-m-d')) ?>">
                    <input type="text" id="attSearchInput" class="form-control" placeholder="Search employee...">
                    <select id="attDepartmentFilter" class="form-control">
                        <option value="">All Departments</option>
                    </select>
                    <select id="attStatusFilter" class="form-control">
                        <option value="">All Statuses</option>
                        <option value="Present">Present</option>
                        <option value="Late">Late</option>
                        <option value="Absent">Absent</option>
                    </select>
                </div>
                <span class="toolbar-meta">Late cutoff: 09:30 AM</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Employee ID</th>
                                <th>Employee Name</th>
                                <th>Department</th>
                                <th>Date</th>
                                <th>Check-In</th>
                                <th>Check-Out</th>
                                <th>Status</th>
                                <th class="text-right">History</th>
                            </tr>
                        </thead>
                        <tbody id="attDailyTableBody">
                            <tr><td colspan="8" class="text-center text-muted">Loading attendance records...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer pagination-bar" id="attDailyPagination"></div>
        </div>
    </div>

    <!-- Individual Employee History View -->
    <div id="historyAttendanceView" hidden>
        <div class="card mb-20">
            <div class="card-body">
                <div class="filter-bar">
                    <select id="historyEmployeeSelect" class="form-control">
                        <option value="">Select an employee...</option>
                    </select>
                    <input type="date" id="historyFromDate" class="form-control" title="From Date">
                    <input type="date" id="historyToDate" class="form-control" title="To Date">
                    <select id="historyStatusFilter" class="form-control">
                        <option value="">All Statuses</option>
                        <option value="Present">Present</option>
                        <option value="Late">Late</option>
                        <option value="Absent">Absent</option>
                    </select>
                    <button type="button" class="btn btn-primary" id="loadHistoryBtn">View History</button>
                </div>
            </div>
        </div>

        <div id="historyResultSection" hidden>
            <section class="stats-grid stats-grid-4 mb-20">
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="stat-label">Logged Days</span>
                        <span class="stat-value" id="histTotalDays">0</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="stat-label">Present</span>
                        <span class="stat-value text-success" id="histPresentDays">0</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="stat-label">Late</span>
                        <span class="stat-value text-warning" id="histLateDays">0</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="stat-label">Absent</span>
                        <span class="stat-value text-danger" id="histAbsentDays">0</span>
                    </div>
                </div>
            </section>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title" id="historyEmployeeHeading">Employee Attendance Log</h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Check-In Time</th>
                                    <th>Check-Out Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="attHistoryTableBody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer pagination-bar" id="attHistoryPagination"></div>
            </div>
        </div>
    </div>
</div>

<?php render_app_footer(['assets/js/admin.js']); ?>
