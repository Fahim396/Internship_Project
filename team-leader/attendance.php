<?php
require_once __DIR__ . '/../includes/layout.php';
$leader = require_role('team_leader');
$preselectEmployeeId = (int) ($_GET['employee_id'] ?? 0);
render_app_header('Team Attendance', 'attendance', $leader);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Team Attendance</h2>
        <p class="page-subheading">Track daily check-ins and review attendance history for your assigned team members.</p>
    </div>
    <div class="page-actions">
        <div class="tab-pills" role="tablist">
            <button type="button" class="tab-pill active" data-tl-att-tab="daily">Daily Team Records</button>
            <button type="button" class="tab-pill" data-tl-att-tab="history">Member History</button>
        </div>
    </div>
</div>

<div id="tlAttendanceRoot" data-preselect-employee="<?= e((string) $preselectEmployeeId) ?>">
    <div id="tlDailyAttView">
        <section class="stats-grid stats-grid-4 mb-20">
            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Team Members</span>
                    <span class="stat-value" id="tlAttTotal">--</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Present</span>
                    <span class="stat-value text-success" id="tlAttPresent">--</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Late</span>
                    <span class="stat-value text-warning" id="tlAttLate">--</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Absent</span>
                    <span class="stat-value text-danger" id="tlAttAbsent">--</span>
                </div>
            </div>
        </section>

        <div class="card">
            <div class="card-header toolbar-wrap">
                <div class="filter-bar">
                    <input type="date" id="tlAttDateInput" class="form-control" value="<?= e(date('Y-m-d')) ?>">
                    <input type="text" id="tlAttSearchInput" class="form-control" placeholder="Search team member...">
                    <select id="tlAttStatusFilter" class="form-control">
                        <option value="">All Statuses</option>
                        <option value="Present">Present</option>
                        <option value="Late">Late</option>
                        <option value="Absent">Absent</option>
                    </select>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Employee ID</th>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Date</th>
                                <th>Check-In</th>
                                <th>Check-Out</th>
                                <th>Status</th>
                                <th class="text-right">History</th>
                            </tr>
                        </thead>
                        <tbody id="tlAttDailyBody">
                            <tr><td colspan="8" class="text-center text-muted">Loading attendance...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer pagination-bar" id="tlAttDailyPagination"></div>
        </div>
    </div>

    <div id="tlHistoryAttView" hidden>
        <div class="card mb-20">
            <div class="card-body">
                <div class="filter-bar">
                    <select id="tlHistEmployeeSelect" class="form-control">
                        <option value="">Select team member...</option>
                    </select>
                    <input type="date" id="tlHistFromDate" class="form-control">
                    <input type="date" id="tlHistToDate" class="form-control">
                    <select id="tlHistStatusFilter" class="form-control">
                        <option value="">All Statuses</option>
                        <option value="Present">Present</option>
                        <option value="Late">Late</option>
                        <option value="Absent">Absent</option>
                    </select>
                    <button type="button" class="btn btn-primary" id="tlLoadHistoryBtn">View History</button>
                </div>
            </div>
        </div>

        <div id="tlHistoryResultSection" hidden>
            <section class="stats-grid stats-grid-4 mb-20">
                <div class="stat-card"><div class="stat-info"><span class="stat-label">Logged Days</span><span class="stat-value" id="tlHistTotalDays">0</span></div></div>
                <div class="stat-card"><div class="stat-info"><span class="stat-label">Present</span><span class="stat-value text-success" id="tlHistPresentDays">0</span></div></div>
                <div class="stat-card"><div class="stat-info"><span class="stat-label">Late</span><span class="stat-value text-warning" id="tlHistLateDays">0</span></div></div>
                <div class="stat-card"><div class="stat-info"><span class="stat-label">Absent</span><span class="stat-value text-danger" id="tlHistAbsentDays">0</span></div></div>
            </section>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title" id="tlHistoryHeading">Member Attendance History</h3>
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
                            <tbody id="tlAttHistoryBody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer pagination-bar" id="tlAttHistoryPagination"></div>
            </div>
        </div>
    </div>
</div>

<?php render_app_footer(['assets/js/team-leader.js']); ?>
