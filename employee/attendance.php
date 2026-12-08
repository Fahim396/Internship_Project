<?php
require_once __DIR__ . '/../includes/layout.php';
$user = require_role('employee');
render_app_header('My Attendance', 'attendance', $user);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">My Attendance</h2>
        <p class="page-subheading">Record daily check-in/check-out and review your attendance history.</p>
    </div>
</div>

<div id="employeeAttendanceRoot">
    <div class="grid-2 mb-20">
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Today's Attendance</h3>
                    <p class="card-subtitle"><?= e(date('l, F j, Y')) ?></p>
                </div>
                <span id="myTodayBadge" class="badge badge-neutral">Loading...</span>
            </div>
            <div class="card-body">
                <div class="attendance-times-box">
                    <div>
                        <span class="att-time-label">Check-In</span>
                        <strong class="att-time-val" id="myCheckInTime">--:--</strong>
                    </div>
                    <div>
                        <span class="att-time-label">Check-Out</span>
                        <strong class="att-time-val" id="myCheckOutTime">--:--</strong>
                    </div>
                </div>
                <div class="attendance-btn-row mt-20">
                    <button type="button" class="btn btn-success" id="myCheckInBtn">Check In</button>
                    <button type="button" class="btn btn-primary" id="myCheckOutBtn">Check Out</button>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Attendance Summary</h3>
            </div>
            <div class="card-body">
                <div class="mini-stats-grid">
                    <div class="mini-stat">
                        <span class="stat-label">Logged Days</span>
                        <strong id="myTotalDays">0</strong>
                    </div>
                    <div class="mini-stat">
                        <span class="stat-label">Present</span>
                        <strong class="text-success" id="myPresentDays">0</strong>
                    </div>
                    <div class="mini-stat">
                        <span class="stat-label">Late</span>
                        <strong class="text-warning" id="myLateDays">0</strong>
                    </div>
                    <div class="mini-stat">
                        <span class="stat-label">Absent</span>
                        <strong class="text-danger" id="myAbsentDays">0</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header toolbar-wrap">
            <h3 class="card-title">Attendance History</h3>
            <div class="filter-bar">
                <input type="date" id="myAttFromDate" class="form-control" title="From Date">
                <input type="date" id="myAttToDate" class="form-control" title="To Date">
                <select id="myAttStatusFilter" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="Present">Present</option>
                    <option value="Late">Late</option>
                    <option value="Absent">Absent</option>
                </select>
                <button type="button" class="btn btn-secondary" id="myAttResetBtn">Reset</button>
            </div>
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
                    <tbody id="myAttendanceTableBody">
                        <tr><td colspan="4" class="text-center text-muted">Loading attendance history...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer pagination-bar" id="myAttendancePagination"></div>
    </div>
</div>

<?php render_app_footer(['assets/js/employee.js']); ?>
