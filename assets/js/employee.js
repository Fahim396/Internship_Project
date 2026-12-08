/**
 * Employee Panel Controllers
 */

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('employeeDashboardRoot')) initEmployeeDashboard();
    if (document.getElementById('employeeProfileRoot')) initEmployeeProfile();
    if (document.getElementById('employeeAttendanceRoot')) initEmployeeAttendance();
    if (document.getElementById('employeeTasksRoot')) initEmployeeTasks();
    if (document.getElementById('taskDetailsRoot')) initTaskDetails();
    if (document.getElementById('updateTaskStatusRoot')) initUpdateTaskStatus();
});

/* --------------------------------------------------------------------------
   1. Employee Dashboard
   -------------------------------------------------------------------------- */
function initEmployeeDashboard() {
    const clockEl = document.getElementById('dashClockDisplay');
    const checkInBtn = document.getElementById('dashCheckInBtn');
    const checkOutBtn = document.getElementById('dashCheckOutBtn');

    if (clockEl) {
        const updateClock = () => {
            clockEl.textContent = new Date().toLocaleTimeString([], {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
            });
        };
        updateClock();
        setInterval(updateClock, 1000);
    }

    async function loadDashboard() {
        try {
            const res = await App.api('api/employee/dashboard.php');
            const { today_attendance, task_stats, recent_tasks } = res.data;

            document.getElementById('empTodayStatus').innerHTML = App.statusBadge(today_attendance.status);
            document.getElementById('dashCheckInVal').textContent = App.formatTime(today_attendance.check_in_time);
            document.getElementById('dashCheckOutVal').textContent = App.formatTime(today_attendance.check_out_time);

            if (today_attendance.check_in_time) {
                document.getElementById('empTodayTimes').textContent =
                    `In: ${App.formatTime(today_attendance.check_in_time)}` +
                    (today_attendance.check_out_time ? ` | Out: ${App.formatTime(today_attendance.check_out_time)}` : '');
            } else {
                document.getElementById('empTodayTimes').textContent = 'Not checked in yet';
            }

            checkInBtn.disabled = Boolean(today_attendance.check_in_time);
            checkOutBtn.disabled = !today_attendance.check_in_time || Boolean(today_attendance.check_out_time);

            document.getElementById('empTotalTasks').textContent = task_stats.total_tasks;
            document.getElementById('empInProgressMeta').textContent = `${task_stats.in_progress_tasks} in progress`;
            document.getElementById('empPendingTasks').textContent = task_stats.pending_tasks;
            document.getElementById('empCompletedTasks').textContent = task_stats.completed_tasks;

            const tbody = document.getElementById('empRecentTasksBody');
            if (!recent_tasks.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No tasks assigned to you yet.</td></tr>';
            } else {
                tbody.innerHTML = recent_tasks.map((t) => `
                    <tr>
                        <td>
                            <strong>${App.escapeHtml(t.title)}</strong>
                            ${Number(t.is_overdue) === 1 ? '<span class="badge badge-danger" style="margin-left:6px;">Overdue</span>' : ''}
                        </td>
                        <td>${App.statusBadge(t.priority)}</td>
                        <td>${App.escapeHtml(t.deadline)}</td>
                        <td>${App.statusBadge(t.status)}</td>
                        <td class="text-right">
                            <div class="table-actions">
                                <a href="${App.url(`employee/task-details.php?id=${t.assignment_id}`)}" class="btn btn-sm btn-outline">Details</a>
                                <a href="${App.url(`employee/update-task-status.php?id=${t.assignment_id}`)}" class="btn btn-sm btn-primary">Update</a>
                            </div>
                        </td>
                    </tr>
                `).join('');
            }
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    async function submitAttendanceAction(action) {
        try {
            const res = await App.api('api/employee/attendance.php', {
                method: 'POST',
                body: { action },
            });
            App.toast(res.message);
            loadDashboard();
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    checkInBtn.addEventListener('click', () => submitAttendanceAction('check_in'));
    checkOutBtn.addEventListener('click', () => submitAttendanceAction('check_out'));

    loadDashboard();
}

/* --------------------------------------------------------------------------
   2. Employee Profile
   -------------------------------------------------------------------------- */
function initEmployeeProfile() {
    const form = document.getElementById('employeeProfileForm');
    const saveBtn = document.getElementById('saveEmpProfileBtn');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fullName = document.getElementById('empProfileFullName').value.trim();
        const phone = document.getElementById('empProfilePhone').value.trim();
        const currentPassword = document.getElementById('empCurrentPassword').value;
        const newPassword = document.getElementById('empNewPassword').value;
        const confirmPassword = document.getElementById('empConfirmPassword').value;

        if (!fullName || !phone) {
            App.toast('Full name and phone number are required.', 'error');
            return;
        }
        if (newPassword) {
            if (!currentPassword) {
                App.toast('Please enter your current password to change password.', 'error');
                return;
            }
            if (newPassword.length < 8) {
                App.toast('New password must be at least 8 characters long.', 'error');
                return;
            }
            if (newPassword !== confirmPassword) {
                App.toast('New passwords do not match.', 'error');
                return;
            }
        }

        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';

        try {
            const res = await App.api('api/employee/profile.php', {
                method: 'PUT',
                body: {
                    full_name: fullName,
                    phone,
                    current_password: currentPassword,
                    new_password: newPassword,
                    confirm_password: confirmPassword,
                },
            });
            App.toast(res.message);
            document.getElementById('empProfileSummaryName').textContent = fullName;
            document.getElementById('empCurrentPassword').value = '';
            document.getElementById('empNewPassword').value = '';
            document.getElementById('empConfirmPassword').value = '';
        } catch (err) {
            App.toast(err.message, 'error');
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Save Changes';
        }
    });
}

/* --------------------------------------------------------------------------
   3. My Attendance
   -------------------------------------------------------------------------- */
function initEmployeeAttendance() {
    const checkInBtn = document.getElementById('myCheckInBtn');
    const checkOutBtn = document.getElementById('myCheckOutBtn');
    const fromInput = document.getElementById('myAttFromDate');
    const toInput = document.getElementById('myAttToDate');
    const statusFilter = document.getElementById('myAttStatusFilter');
    const resetBtn = document.getElementById('myAttResetBtn');
    const tbody = document.getElementById('myAttendanceTableBody');
    const paginationEl = document.getElementById('myAttendancePagination');

    async function loadAttendance(page = 1) {
        const params = new URLSearchParams({
            from_date: fromInput.value,
            to_date: toInput.value,
            status: statusFilter.value,
            page: String(page),
            limit: '10',
        });

        try {
            const res = await App.api(`api/employee/attendance.php?${params.toString()}`);
            const { today, records, summary, pagination } = res.data;

            const todayBadge = document.getElementById('myTodayBadge');
            if (today) {
                todayBadge.outerHTML = `<span id="myTodayBadge">${App.statusBadge(today.status)}</span>`;
                document.getElementById('myCheckInTime').textContent = App.formatTime(today.check_in_time);
                document.getElementById('myCheckOutTime').textContent = App.formatTime(today.check_out_time);
                checkInBtn.disabled = Boolean(today.check_in_time);
                checkOutBtn.disabled = !today.check_in_time || Boolean(today.check_out_time);
            } else {
                document.getElementById('myTodayBadge').className = 'badge badge-neutral';
                document.getElementById('myTodayBadge').textContent = 'Not Checked In';
                document.getElementById('myCheckInTime').textContent = '--:--';
                document.getElementById('myCheckOutTime').textContent = '--:--';
                checkInBtn.disabled = false;
                checkOutBtn.disabled = true;
            }

            document.getElementById('myTotalDays').textContent = summary.total_days;
            document.getElementById('myPresentDays').textContent = summary.present_days;
            document.getElementById('myLateDays').textContent = summary.late_days;
            document.getElementById('myAbsentDays').textContent = summary.absent_days;

            if (!records.length) {
                tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No attendance records found.</td></tr>';
            } else {
                tbody.innerHTML = records.map((r) => `
                    <tr>
                        <td><strong>${App.escapeHtml(r.attendance_date)}</strong></td>
                        <td>${App.formatTime(r.check_in_time)}</td>
                        <td>${App.formatTime(r.check_out_time)}</td>
                        <td>${App.statusBadge(r.status)}</td>
                    </tr>
                `).join('');
            }

            App.renderPagination(paginationEl, pagination, loadAttendance);
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    async function markAttendance(action) {
        try {
            const res = await App.api('api/employee/attendance.php', {
                method: 'POST',
                body: { action },
            });
            App.toast(res.message);
            loadAttendance(1);
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    checkInBtn.addEventListener('click', () => markAttendance('check_in'));
    checkOutBtn.addEventListener('click', () => markAttendance('check_out'));
    fromInput.addEventListener('change', () => loadAttendance(1));
    toInput.addEventListener('change', () => loadAttendance(1));
    statusFilter.addEventListener('change', () => loadAttendance(1));
    resetBtn.addEventListener('click', () => {
        fromInput.value = '';
        toInput.value = '';
        statusFilter.value = '';
        loadAttendance(1);
    });

    loadAttendance(1);
}

/* --------------------------------------------------------------------------
   4. My Tasks
   -------------------------------------------------------------------------- */
function initEmployeeTasks() {
    const searchInput = document.getElementById('empTaskSearchInput');
    const statusFilter = document.getElementById('empTaskStatusFilter');
    const prioFilter = document.getElementById('empTaskPriorityFilter');
    const resetBtn = document.getElementById('empTaskResetBtn');
    const tbody = document.getElementById('empTasksTableBody');
    const paginationEl = document.getElementById('empTasksPagination');

    async function loadTasks(page = 1) {
        const params = new URLSearchParams({
            page: String(page),
            limit: '10',
            search: searchInput.value.trim(),
            status: statusFilter.value,
            priority: prioFilter.value,
        });

        try {
            const res = await App.api(`api/employee/tasks.php?${params.toString()}`);
            const { tasks, pagination } = res.data;

            if (!tasks.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No tasks found.</td></tr>';
            } else {
                tbody.innerHTML = tasks.map((t) => `
                    <tr>
                        <td>
                            <strong>${App.escapeHtml(t.title)}</strong>
                            ${Number(t.is_overdue) === 1 ? '<span class="badge badge-danger" style="margin-left:6px;">Overdue</span>' : ''}
                            <div class="text-muted" style="font-size:12px;">${App.escapeHtml(t.description.slice(0, 65))}${t.description.length > 65 ? '...' : ''}</div>
                        </td>
                        <td>${App.statusBadge(t.priority)}</td>
                        <td>${App.escapeHtml(t.deadline)}</td>
                        <td>${App.statusBadge(t.status)}</td>
                        <td>${App.escapeHtml(t.assigned_by_name)}</td>
                        <td class="text-right">
                            <div class="table-actions">
                                <a href="${App.url(`employee/task-details.php?id=${t.assignment_id}`)}" class="btn btn-sm btn-outline">Details</a>
                                <a href="${App.url(`employee/update-task-status.php?id=${t.assignment_id}`)}" class="btn btn-sm btn-primary">Update Status</a>
                            </div>
                        </td>
                    </tr>
                `).join('');
            }

            App.renderPagination(paginationEl, pagination, loadTasks);
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    let timer;
    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => loadTasks(1), 250);
    });
    statusFilter.addEventListener('change', () => loadTasks(1));
    prioFilter.addEventListener('change', () => loadTasks(1));
    resetBtn.addEventListener('click', () => {
        searchInput.value = '';
        statusFilter.value = '';
        prioFilter.value = '';
        loadTasks(1);
    });

    loadTasks(1);
}

/* --------------------------------------------------------------------------
   5. Task Details
   -------------------------------------------------------------------------- */
async function initTaskDetails() {
    const root = document.getElementById('taskDetailsRoot');
    const body = document.getElementById('taskDetailsBody');
    const assignmentId = Number(root.getAttribute('data-assignment-id'));

    if (!assignmentId) {
        body.innerHTML = '<div class="alert alert-danger">No task was specified. Please select a task from My Tasks.</div>';
        return;
    }

    try {
        const res = await App.api(`api/employee/tasks.php?id=${assignmentId}`);
        const { task, progress_logs } = res.data;

        const logsHtml = progress_logs.length
            ? progress_logs.map((l) => `
                <li class="timeline-item">
                    <div><strong>${App.escapeHtml(l.new_status)}</strong> — ${App.escapeHtml(l.changed_by_name || 'System')}</div>
                    <div class="text-muted" style="font-size:12px;">${App.formatDateTime(l.created_at)}</div>
                    ${l.remarks ? `<div style="margin-top:4px;">${App.escapeHtml(l.remarks)}</div>` : ''}
                </li>
            `).join('')
            : '<li class="text-muted">No status updates yet.</li>';

        body.innerHTML = `
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px;" class="mb-20">
                <div>
                    <h3 style="margin:0 0 6px; font-size:20px;">${App.escapeHtml(task.title)}</h3>
                    <div class="text-muted">Assigned by: <strong>${App.escapeHtml(task.assigned_by_name)}</strong> on ${App.formatDateTime(task.assigned_at)}</div>
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    ${App.statusBadge(task.priority)}
                    ${App.statusBadge(task.status)}
                    ${Number(task.is_overdue) === 1 ? '<span class="badge badge-danger">Overdue</span>' : ''}
                </div>
            </div>

            <dl class="detail-list mb-20">
                <div class="detail-row"><dt>Deadline</dt><dd>${App.escapeHtml(task.deadline)}</dd></div>
                <div class="detail-row"><dt>Completed At</dt><dd>${task.completed_at ? App.formatDateTime(task.completed_at) : 'Not completed yet'}</dd></div>
            </dl>

            <div class="form-group">
                <div class="form-label">Task Description</div>
                <div class="task-detail-block">${App.escapeHtml(task.description)}</div>
            </div>

            <div class="form-group">
                <div class="form-label">Instructions</div>
                <div class="task-detail-block">${App.escapeHtml(task.instructions || 'No specific instructions provided.')}</div>
            </div>

            <div class="form-group">
                <div class="form-label">Your Progress Note</div>
                <div class="task-detail-block">${App.escapeHtml(task.progress_note || 'No progress note added yet.')}</div>
            </div>

            ${task.reviewed_at ? `
                <div class="alert alert-success">
                    <strong>Reviewed by ${App.escapeHtml(task.reviewed_by_name || 'Admin')}</strong> on ${App.formatDateTime(task.reviewed_at)}
                    <div style="margin-top:4px;">Remarks: ${App.escapeHtml(task.review_note || 'Approved')}</div>
                </div>
            ` : ''}

            <div class="mt-20">
                <div class="form-label">Status History</div>
                <ul class="timeline-list">${logsHtml}</ul>
            </div>
        `;
    } catch (err) {
        body.innerHTML = `<div class="alert alert-danger">${App.escapeHtml(err.message)}</div>`;
    }
}

/* --------------------------------------------------------------------------
   6. Update Task Status
   -------------------------------------------------------------------------- */
async function initUpdateTaskStatus() {
    const root = document.getElementById('updateTaskStatusRoot');
    const preselectId = Number(root.getAttribute('data-assignment-id') || 0);
    const form = document.getElementById('updateTaskStatusForm');
    const taskSelect = document.getElementById('statusTaskSelect');
    const previewBox = document.getElementById('selectedTaskPreview');
    const previewMeta = document.getElementById('previewTaskMeta');
    const previewDesc = document.getElementById('previewTaskDesc');
    const statusSelect = document.getElementById('newTaskStatus');
    const noteInput = document.getElementById('taskProgressNote');
    const submitBtn = document.getElementById('submitTaskStatusBtn');

    let taskMap = new Map();

    function updatePreview(id) {
        const task = taskMap.get(Number(id));
        if (!task) {
            previewBox.hidden = true;
            return;
        }
        previewBox.hidden = false;
        previewMeta.innerHTML = `Deadline: <strong>${App.escapeHtml(task.deadline)}</strong> &bull; Priority: ${App.statusBadge(task.priority)} &bull; Current: ${App.statusBadge(task.status)}`;
        previewDesc.textContent = task.description;
        statusSelect.value = task.status;
        noteInput.value = task.progress_note || '';
    }

    try {
        const res = await App.api('api/employee/tasks.php?limit=50');
        const tasks = res.data.tasks || [];

        if (!tasks.length) {
            taskSelect.innerHTML = '<option value="">No assigned tasks available</option>';
            submitBtn.disabled = true;
            return;
        }

        taskSelect.innerHTML = '<option value="">-- Select a task --</option>' +
            tasks.map((t) => {
                taskMap.set(Number(t.assignment_id), t);
                return `<option value="${t.assignment_id}">${App.escapeHtml(t.title)} (${App.escapeHtml(t.status)} - Due ${App.escapeHtml(t.deadline)})</option>`;
            }).join('');

        if (preselectId > 0 && taskMap.has(preselectId)) {
            taskSelect.value = String(preselectId);
            updatePreview(preselectId);
        }
    } catch (err) {
        App.toast(err.message, 'error');
    }

    taskSelect.addEventListener('change', () => {
        updatePreview(taskSelect.value);
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const assignmentId = Number(taskSelect.value);
        if (!assignmentId) {
            App.toast('Please select a task to update.', 'error');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Updating...';

        try {
            const res = await App.api('api/employee/tasks.php', {
                method: 'PUT',
                body: {
                    assignment_id: assignmentId,
                    status: statusSelect.value,
                    progress_note: noteInput.value.trim(),
                },
            });
            App.toast(res.message);
            setTimeout(() => {
                window.location.href = App.url(`employee/task-details.php?id=${assignmentId}`);
            }, 700);
        } catch (err) {
            App.toast(err.message, 'error');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Save Status Update';
        }
    });
}
