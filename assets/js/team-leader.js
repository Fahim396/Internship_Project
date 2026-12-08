/**
 * Team Leader / Supervisor Panel Controllers
 */

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('tlDashboardRoot')) initTlDashboard();
    if (document.getElementById('tlMembersPageRoot')) initTlMembers();
    if (document.getElementById('tlAttendanceRoot')) initTlAttendance();
    if (document.getElementById('tlAssignTaskRoot')) initTlAssignTask();
    if (document.getElementById('tlTasksPageRoot')) initTlTasks();
    if (document.getElementById('tlProfileRoot')) initTlProfile();
});

async function fetchTeamMemberOptions(selectEl, placeholder = 'Select Team Member') {
    if (!selectEl) return [];
    const res = await App.api('api/team-leader/team-members.php?all=1');
    const members = res.data.members || [];
    selectEl.innerHTML = `<option value="">${App.escapeHtml(placeholder)}</option>` +
        members.map((m) =>
            `<option value="${m.id}">${App.escapeHtml(m.employee_code)} — ${App.escapeHtml(m.full_name)} (${App.escapeHtml(m.department)})</option>`
        ).join('');
    return members;
}

/* --------------------------------------------------------------------------
   1. Team Leader Dashboard
   -------------------------------------------------------------------------- */
async function initTlDashboard() {
    try {
        const res = await App.api('api/team-leader/dashboard.php');
        const { kpis, recent_activities, recent_tasks } = res.data;

        document.getElementById('tlTotalMembers').textContent = kpis.total_team_members;
        document.getElementById('tlPresentToday').textContent = kpis.present_today;
        document.getElementById('tlLateBreakdown').textContent = `${kpis.on_time_today} on-time, ${kpis.late_today} late`;
        document.getElementById('tlAbsentToday').textContent = kpis.absent_today;
        document.getElementById('tlTotalTasks').textContent = kpis.total_tasks;
        document.getElementById('tlOverdueMeta').textContent = `${kpis.overdue_tasks} overdue`;
        document.getElementById('tlPendingTasks').textContent = kpis.pending_tasks;
        document.getElementById('tlInProgressTasks').textContent = kpis.in_progress_tasks;
        document.getElementById('tlCompletedTasks').textContent = kpis.completed_tasks;

        const actList = document.getElementById('tlRecentActivitiesList');
        if (!recent_activities.length) {
            actList.innerHTML = '<li class="text-muted">No recent team activities yet.</li>';
        } else {
            actList.innerHTML = recent_activities.map((a) => `
                <li class="activity-item">
                    <span class="activity-dot"></span>
                    <div>
                        <div class="activity-text">${App.escapeHtml(a.description)}</div>
                        <div class="activity-time">${App.formatDateTime(a.created_at)}</div>
                    </div>
                </li>
            `).join('');
        }

        const tasksBody = document.getElementById('tlRecentTasksBody');
        if (!recent_tasks.length) {
            tasksBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No tasks found for your team.</td></tr>';
        } else {
            tasksBody.innerHTML = recent_tasks.map((t) => `
                <tr>
                    <td>
                        <strong>${App.escapeHtml(t.title)}</strong>
                        ${Number(t.is_overdue) === 1 ? '<span class="badge badge-danger" style="margin-left:6px;">Overdue</span>' : ''}
                        <div class="text-muted" style="font-size:12px;">Due: ${App.escapeHtml(t.deadline)}</div>
                    </td>
                    <td>
                        ${App.escapeHtml(t.assignee_name)}
                        ${t.assignee_type === 'team_leader' ? '<span class="badge badge-warning" style="margin-left:4px;">You</span>' : ''}
                    </td>
                    <td>${App.statusBadge(t.priority)}</td>
                    <td>${App.statusBadge(t.status)}</td>
                </tr>
            `).join('');
        }
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

/* --------------------------------------------------------------------------
   2. My Team Members
   -------------------------------------------------------------------------- */
function initTlMembers() {
    const searchInput = document.getElementById('tlMemSearchInput');
    const deptFilter = document.getElementById('tlMemDeptFilter');
    const resetBtn = document.getElementById('tlMemResetBtn');
    const tbody = document.getElementById('tlMembersTableBody');
    const paginationEl = document.getElementById('tlMembersPagination');
    const totalLabel = document.getElementById('tlMemTotalLabel');

    let deptLoaded = false;

    async function loadMembers(page = 1) {
        const params = new URLSearchParams({
            page: String(page),
            limit: '10',
            search: searchInput.value.trim(),
            department: deptFilter.value,
        });

        try {
            const res = await App.api(`api/team-leader/team-members.php?${params.toString()}`);
            const { members, departments, pagination } = res.data;

            if (!deptLoaded) {
                deptFilter.innerHTML = '<option value="">All Departments</option>' +
                    departments.map((d) => `<option value="${App.escapeHtml(d)}">${App.escapeHtml(d)}</option>`).join('');
                deptLoaded = true;
            }

            totalLabel.textContent = `${pagination.total} team member${pagination.total === 1 ? '' : 's'}`;

            if (!members.length) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">No team members assigned to you yet.</td></tr>';
            } else {
                tbody.innerHTML = members.map((m) => `
                    <tr>
                        <td><strong>${App.escapeHtml(m.employee_code)}</strong></td>
                        <td>${App.escapeHtml(m.full_name)}</td>
                        <td>
                            <div>${App.escapeHtml(m.email)}</div>
                            <div class="text-muted" style="font-size:12px;">${App.escapeHtml(m.phone)}</div>
                        </td>
                        <td>${App.escapeHtml(m.designation)}</td>
                        <td><span class="badge badge-neutral">${App.escapeHtml(m.department)}</span></td>
                        <td>${App.statusBadge(m.today_attendance)}</td>
                        <td><span class="badge badge-primary">${Number(m.active_tasks || 0)} open</span></td>
                        <td class="text-right">
                            <div class="table-actions">
                                <a href="${App.url(`team-leader/attendance.php?employee_id=${m.id}`)}" class="btn btn-sm btn-outline">Attendance</a>
                                <a href="${App.url(`team-leader/assign-task.php?employee_id=${m.id}`)}" class="btn btn-sm btn-primary">Assign Task</a>
                            </div>
                        </td>
                    </tr>
                `).join('');
            }

            App.renderPagination(paginationEl, pagination, loadMembers);
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    let timer;
    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => loadMembers(1), 250);
    });
    deptFilter.addEventListener('change', () => loadMembers(1));
    resetBtn.addEventListener('click', () => {
        searchInput.value = '';
        deptFilter.value = '';
        loadMembers(1);
    });

    loadMembers(1);
}

/* --------------------------------------------------------------------------
   3. Team Attendance
   -------------------------------------------------------------------------- */
function initTlAttendance() {
    const root = document.getElementById('tlAttendanceRoot');
    const preselectId = Number(root.getAttribute('data-preselect-employee') || 0);
    const tabs = document.querySelectorAll('[data-tl-att-tab]');
    const dailyView = document.getElementById('tlDailyAttView');
    const historyView = document.getElementById('tlHistoryAttView');

    const dateInput = document.getElementById('tlAttDateInput');
    const searchInput = document.getElementById('tlAttSearchInput');
    const statusFilter = document.getElementById('tlAttStatusFilter');
    const dailyBody = document.getElementById('tlAttDailyBody');
    const dailyPagination = document.getElementById('tlAttDailyPagination');

    const histSelect = document.getElementById('tlHistEmployeeSelect');
    const histFrom = document.getElementById('tlHistFromDate');
    const histTo = document.getElementById('tlHistToDate');
    const histStatus = document.getElementById('tlHistStatusFilter');
    const loadHistBtn = document.getElementById('tlLoadHistoryBtn');
    const histSection = document.getElementById('tlHistoryResultSection');
    const histBody = document.getElementById('tlAttHistoryBody');
    const histPagination = document.getElementById('tlAttHistoryPagination');

    function switchTab(name) {
        tabs.forEach((t) => t.classList.toggle('active', t.getAttribute('data-tl-att-tab') === name));
        dailyView.hidden = name !== 'daily';
        historyView.hidden = name !== 'history';
    }

    tabs.forEach((tab) => tab.addEventListener('click', () => switchTab(tab.getAttribute('data-tl-att-tab'))));

    async function loadDaily(page = 1) {
        const params = new URLSearchParams({
            mode: 'daily',
            date: dateInput.value,
            search: searchInput.value.trim(),
            status: statusFilter.value,
            page: String(page),
            limit: '10',
        });

        try {
            const res = await App.api(`api/team-leader/attendance.php?${params.toString()}`);
            const { records, summary, pagination } = res.data;

            document.getElementById('tlAttTotal').textContent = summary.total_members;
            document.getElementById('tlAttPresent').textContent = summary.present_count;
            document.getElementById('tlAttLate').textContent = summary.late_count;
            document.getElementById('tlAttAbsent').textContent = summary.absent_count;

            if (!records.length) {
                dailyBody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">No attendance records for your team.</td></tr>';
            } else {
                dailyBody.innerHTML = records.map((r) => `
                    <tr>
                        <td><strong>${App.escapeHtml(r.employee_code)}</strong></td>
                        <td>${App.escapeHtml(r.full_name)}</td>
                        <td>${App.escapeHtml(r.department)}</td>
                        <td>${App.escapeHtml(r.attendance_date)}</td>
                        <td>${App.formatTime(r.check_in_time)}</td>
                        <td>${App.formatTime(r.check_out_time)}</td>
                        <td>${App.statusBadge(r.status)}</td>
                        <td class="text-right">
                            <button type="button" class="btn btn-sm btn-outline" data-tl-hist-id="${r.employee_id}">View History</button>
                        </td>
                    </tr>
                `).join('');

                dailyBody.querySelectorAll('[data-tl-hist-id]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        histSelect.value = btn.getAttribute('data-tl-hist-id');
                        switchTab('history');
                        loadHistory(1);
                    });
                });
            }

            App.renderPagination(dailyPagination, pagination, loadDaily);
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    async function loadHistory(page = 1) {
        const empId = histSelect.value;
        if (!empId) {
            App.toast('Please select a team member.', 'error');
            return;
        }

        const params = new URLSearchParams({
            mode: 'history',
            employee_id: empId,
            from_date: histFrom.value,
            to_date: histTo.value,
            status: histStatus.value,
            page: String(page),
            limit: '10',
        });

        try {
            const res = await App.api(`api/team-leader/attendance.php?${params.toString()}`);
            const { employee, records, summary, pagination } = res.data;

            histSection.hidden = false;
            document.getElementById('tlHistoryHeading').textContent =
                `${employee.full_name} (${employee.employee_code}) — ${employee.department}`;
            document.getElementById('tlHistTotalDays').textContent = summary.total_days;
            document.getElementById('tlHistPresentDays').textContent = summary.present_days;
            document.getElementById('tlHistLateDays').textContent = summary.late_days;
            document.getElementById('tlHistAbsentDays').textContent = summary.absent_days;

            if (!records.length) {
                histBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No attendance records found.</td></tr>';
            } else {
                histBody.innerHTML = records.map((r) => `
                    <tr>
                        <td><strong>${App.escapeHtml(r.attendance_date)}</strong></td>
                        <td>${App.formatTime(r.check_in_time)}</td>
                        <td>${App.formatTime(r.check_out_time)}</td>
                        <td>${App.statusBadge(r.status)}</td>
                    </tr>
                `).join('');
            }

            App.renderPagination(histPagination, pagination, loadHistory);
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    let timer;
    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => loadDaily(1), 250);
    });
    dateInput.addEventListener('change', () => loadDaily(1));
    statusFilter.addEventListener('change', () => loadDaily(1));
    loadHistBtn.addEventListener('click', () => loadHistory(1));

    fetchTeamMemberOptions(histSelect, 'Select team member...').then(() => {
        if (preselectId > 0) {
            histSelect.value = String(preselectId);
            switchTab('history');
            loadHistory(1);
        }
    });

    loadDaily(1);
}

/* --------------------------------------------------------------------------
   4. Assign Team Task
   -------------------------------------------------------------------------- */
function initTlAssignTask() {
    const root = document.getElementById('tlAssignTaskRoot');
    const preselectId = Number(root.getAttribute('data-preselect-employee') || 0);
    const form = document.getElementById('tlAssignTaskForm');
    const empSelect = document.getElementById('tlTaskEmployeeId');
    const submitBtn = document.getElementById('tlAssignTaskBtn');

    fetchTeamMemberOptions(empSelect, 'Select Team Member').then((members) => {
        if (preselectId > 0) {
            empSelect.value = String(preselectId);
        }
        if (!members.length) {
            empSelect.innerHTML = '<option value="">No team members assigned to your team</option>';
            submitBtn.disabled = true;
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = {
            title: document.getElementById('tlTaskTitle').value.trim(),
            employee_id: Number(empSelect.value),
            priority: document.getElementById('tlTaskPriority').value,
            deadline: document.getElementById('tlTaskDeadline').value,
            description: document.getElementById('tlTaskDescription').value.trim(),
            instructions: document.getElementById('tlTaskInstructions').value.trim(),
        };

        if (!payload.title || !payload.employee_id || !payload.deadline || !payload.description) {
            App.toast('Please complete all required task fields.', 'error');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Assigning...';

        try {
            const res = await App.api('api/team-leader/tasks.php', {
                method: 'POST',
                body: payload,
            });
            App.toast(res.message);
            setTimeout(() => {
                window.location.href = App.url('team-leader/tasks.php');
            }, 700);
        } catch (err) {
            App.toast(err.message, 'error');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Assign Task';
        }
    });
}

/* --------------------------------------------------------------------------
   5. Team Task Monitoring, Progress Update & Completed Review
   -------------------------------------------------------------------------- */
function initTlTasks() {
    const searchInput = document.getElementById('tlTaskSearchInput');
    const scopeFilter = document.getElementById('tlTaskScopeFilter');
    const statusFilter = document.getElementById('tlTaskStatusFilter');
    const prioFilter = document.getElementById('tlTaskPriorityFilter');
    const tbody = document.getElementById('tlTasksTableBody');
    const paginationEl = document.getElementById('tlTasksPagination');
    const inspectModal = document.getElementById('tlInspectModal');
    const inspectBody = document.getElementById('tlInspectBody');

    let currentPage = 1;

    document.querySelectorAll('[data-close-tl-inspect]').forEach((btn) => {
        btn.addEventListener('click', () => { inspectModal.hidden = true; });
    });

    async function loadTasks(page = 1) {
        currentPage = page;
        const params = new URLSearchParams({
            page: String(page),
            limit: '10',
            search: searchInput.value.trim(),
            scope: scopeFilter.value,
            status: statusFilter.value,
            priority: prioFilter.value,
        });

        try {
            const res = await App.api(`api/team-leader/tasks.php?${params.toString()}`);
            const { tasks, summary, pagination } = res.data;

            document.getElementById('tlMonTotal').textContent = summary.total;
            document.getElementById('tlMonPending').textContent = summary.pending;
            document.getElementById('tlMonProgress').textContent = summary.in_progress;
            document.getElementById('tlMonCompleted').textContent = summary.completed;

            if (!tasks.length) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No tasks found for your team.</td></tr>';
            } else {
                tbody.innerHTML = tasks.map((t) => {
                    let reviewBadge = '<span class="badge badge-neutral">N/A</span>';
                    if (t.status === 'Completed') {
                        reviewBadge = t.reviewed_at
                            ? '<span class="badge badge-success">Reviewed</span>'
                            : '<span class="badge badge-warning">Awaiting Review</span>';
                    }
                    const assigneeTag = t.assignee_type === 'team_leader'
                        ? '<span class="badge badge-warning" style="margin-left:4px;">Assigned to You</span>'
                        : '';
                    return `
                        <tr>
                            <td>
                                <strong>${App.escapeHtml(t.title)}</strong>
                                <div style="margin-top:4px;">${App.statusBadge(t.priority)}</div>
                            </td>
                            <td>
                                <div>${App.escapeHtml(t.assignee_name)} ${assigneeTag}</div>
                                <div class="text-muted" style="font-size:12px;">${App.escapeHtml(t.assignee_code || '')}</div>
                            </td>
                            <td>${App.escapeHtml(t.assigned_by_name)}</td>
                            <td>
                                ${App.escapeHtml(t.deadline)}
                                ${Number(t.is_overdue) === 1 ? '<div><span class="badge badge-danger">Overdue</span></div>' : ''}
                            </td>
                            <td>${App.statusBadge(t.status)}</td>
                            <td>${reviewBadge}</td>
                            <td class="text-right">
                                <button type="button" class="btn btn-sm btn-primary" data-tl-inspect="${t.assignment_id}">
                                    Inspect &amp; Update
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');

                tbody.querySelectorAll('[data-tl-inspect]').forEach((btn) => {
                    btn.addEventListener('click', () => openInspectModal(btn.getAttribute('data-tl-inspect')));
                });
            }

            App.renderPagination(paginationEl, pagination, loadTasks);
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    async function openInspectModal(assignmentId) {
        inspectBody.innerHTML = '<p class="text-muted">Loading task details...</p>';
        inspectModal.hidden = false;

        try {
            const res = await App.api(`api/team-leader/tasks.php?id=${assignmentId}`);
            const { task, progress_logs } = res.data;

            const logsHtml = progress_logs.length
                ? progress_logs.map((l) => `
                    <li class="timeline-item">
                        <div><strong>${App.escapeHtml(l.new_status)}</strong> by ${App.escapeHtml(l.changed_by_name || 'System')}</div>
                        <div class="text-muted" style="font-size:12px;">${App.formatDateTime(l.created_at)}</div>
                        ${l.remarks ? `<div style="margin-top:4px;">${App.escapeHtml(l.remarks)}</div>` : ''}
                    </li>
                `).join('')
                : '<li class="text-muted">No status updates recorded.</li>';

            let reviewHtml = '';
            if (task.assignee_type === 'employee' && task.status === 'Completed') {
                if (task.reviewed_at) {
                    reviewHtml = `
                        <div class="alert alert-success mt-16">
                            <strong>Reviewed by ${App.escapeHtml(task.reviewed_by_name || 'Supervisor')}</strong> on ${App.formatDateTime(task.reviewed_at)}
                            <div style="margin-top:4px;">Note: ${App.escapeHtml(task.review_note || 'Approved')}</div>
                        </div>
                    `;
                } else {
                    reviewHtml = `
                        <form id="tlReviewTaskForm" class="mt-16" style="padding:14px; border:1px solid var(--border-color); border-radius:8px; background:var(--bg-subtle);">
                            <div class="form-group">
                                <label for="tlReviewNote" class="form-label">Review Completed Task</label>
                                <textarea id="tlReviewNote" class="form-control" rows="2" placeholder="Enter approval or verification remarks..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-success btn-sm">Approve &amp; Mark Reviewed</button>
                        </form>
                    `;
                }
            }

            inspectBody.innerHTML = `
                <div class="mb-16" style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                    <div>
                        <h4 style="margin:0 0 4px;">${App.escapeHtml(task.title)}</h4>
                        <div class="text-muted">Assignee: <strong>${App.escapeHtml(task.assignee_name)}</strong> &bull; Assigned by: ${App.escapeHtml(task.assigned_by_name)}</div>
                    </div>
                    <div style="display:flex; gap:8px; align-items:center;">
                        ${App.statusBadge(task.priority)}
                        ${App.statusBadge(task.status)}
                    </div>
                </div>

                <dl class="detail-list mb-16">
                    <div class="detail-row"><dt>Deadline</dt><dd>${App.escapeHtml(task.deadline)}</dd></div>
                    <div class="detail-row"><dt>Completed At</dt><dd>${task.completed_at ? App.formatDateTime(task.completed_at) : 'Not yet completed'}</dd></div>
                </dl>

                <div class="form-group">
                    <div class="form-label">Description</div>
                    <div class="task-detail-block">${App.escapeHtml(task.description)}</div>
                </div>

                <div class="form-group">
                    <div class="form-label">Instructions</div>
                    <div class="task-detail-block">${App.escapeHtml(task.instructions || 'No additional instructions.')}</div>
                </div>

                <form id="tlUpdateStatusForm" class="mt-16" style="padding:14px; border:1px solid var(--border-color); border-radius:8px;">
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="tlModalStatus" class="form-label">Update Task Status</label>
                            <select id="tlModalStatus" class="form-control">
                                <option value="Pending">Pending</option>
                                <option value="In Progress">In Progress</option>
                                <option value="Completed">Completed</option>
                            </select>
                        </div>
                        <div class="form-group form-span-2">
                            <label for="tlModalProgressNote" class="form-label">Progress Note / Remarks</label>
                            <textarea id="tlModalProgressNote" class="form-control" rows="2" placeholder="Add supervision or progress update...">${App.escapeHtml(task.progress_note || '')}</textarea>
                        </div>
                    </div>
                    <div class="mt-12">
                        <button type="submit" class="btn btn-primary btn-sm">Save Progress Update</button>
                    </div>
                </form>

                ${reviewHtml}

                <div class="mt-20">
                    <div class="form-label">Status Timeline</div>
                    <ul class="timeline-list">${logsHtml}</ul>
                </div>
            `;

            document.getElementById('tlModalStatus').value = task.status;

            document.getElementById('tlUpdateStatusForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                try {
                    const updRes = await App.api('api/team-leader/tasks.php', {
                        method: 'PUT',
                        body: {
                            action: 'update_status',
                            assignment_id: Number(assignmentId),
                            status: document.getElementById('tlModalStatus').value,
                            progress_note: document.getElementById('tlModalProgressNote').value.trim(),
                        },
                    });
                    App.toast(updRes.message);
                    inspectModal.hidden = true;
                    loadTasks(currentPage);
                } catch (err) {
                    App.toast(err.message, 'error');
                }
            });

            const revForm = document.getElementById('tlReviewTaskForm');
            if (revForm) {
                revForm.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    try {
                        const revRes = await App.api('api/team-leader/tasks.php', {
                            method: 'PUT',
                            body: {
                                action: 'review',
                                assignment_id: Number(assignmentId),
                                review_note: document.getElementById('tlReviewNote').value.trim(),
                            },
                        });
                        App.toast(revRes.message);
                        inspectModal.hidden = true;
                        loadTasks(currentPage);
                    } catch (err) {
                        App.toast(err.message, 'error');
                    }
                });
            }
        } catch (err) {
            inspectBody.innerHTML = `<div class="alert alert-danger">${App.escapeHtml(err.message)}</div>`;
        }
    }

    let timer;
    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => loadTasks(1), 250);
    });
    scopeFilter.addEventListener('change', () => loadTasks(1));
    statusFilter.addEventListener('change', () => loadTasks(1));
    prioFilter.addEventListener('change', () => loadTasks(1));

    loadTasks(1);
}

/* --------------------------------------------------------------------------
   6. Team Leader Profile
   -------------------------------------------------------------------------- */
function initTlProfile() {
    const form = document.getElementById('tlProfileForm');
    const saveBtn = document.getElementById('saveTlProfileBtn');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fullName = document.getElementById('tlProfileFullName').value.trim();
        const phone = document.getElementById('tlProfilePhone').value.trim();
        const currentPassword = document.getElementById('tlCurrentPassword').value;
        const newPassword = document.getElementById('tlNewPassword').value;
        const confirmPassword = document.getElementById('tlConfirmPassword').value;

        if (!fullName || !phone) {
            App.toast('Full name and phone number are required.', 'error');
            return;
        }
        if (newPassword) {
            if (!currentPassword) {
                App.toast('Please enter your current password to set a new password.', 'error');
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
            const res = await App.api('api/team-leader/profile.php', {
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
            document.getElementById('tlProfileSummaryName').textContent = fullName;
            document.getElementById('tlProfileSummaryPhone').textContent = phone;
            document.getElementById('tlCurrentPassword').value = '';
            document.getElementById('tlNewPassword').value = '';
            document.getElementById('tlConfirmPassword').value = '';
        } catch (err) {
            App.toast(err.message, 'error');
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Save Changes';
        }
    });
}
