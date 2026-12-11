/**
 * Admin Panel Controllers
 */

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('adminKpiGrid')) initAdminDashboard();
    if (document.getElementById('accountsPageRoot')) initAccountsPage();
    if (document.getElementById('teamLeadersPageRoot')) initTeamLeadersPage();
    if (document.getElementById('employeesPageRoot')) initEmployeesList();
    if (document.getElementById('addEmployeePageRoot')) initAddEmployee();
    if (document.getElementById('editEmployeePageRoot')) initEditEmployee();
    if (document.getElementById('adminAttendanceRoot')) initAdminAttendance();
    if (document.getElementById('assignTaskPageRoot')) initAssignTask();
    if (document.getElementById('adminTasksPageRoot')) initAdminTasks();
    if (document.getElementById('taskMonitoringRoot')) initTaskMonitoring();
    if (document.getElementById('adminProfileRoot')) initAdminProfile();
});

function accountStatusBadge(status, approvedAt = null) {
    if (status === 'Pending' && approvedAt) {
        return '<span class="badge badge-warning">Pending (Setup Sent)</span>';
    }
    const map = {
        'Pending': 'badge-warning',
        'Active': 'badge-success',
        'Blocked': 'badge-danger',
        'Rejected': 'badge-neutral',
    };
    const cls = map[status] || 'badge-neutral';
    return `<span class="badge ${cls}">${App.escapeHtml(status || 'Active')}</span>`;
}

async function fetchAllEmployeesOptions(selectEl, placeholder = 'Select Employee') {
    if (!selectEl) return [];
    const res = await App.api('api/admin/employees.php?all=1');
    const employees = res.data.employees || [];
    selectEl.innerHTML = `<option value="">${App.escapeHtml(placeholder)}</option>` +
        employees.map((e) =>
            `<option value="${e.id}">${App.escapeHtml(e.employee_code)} — ${App.escapeHtml(e.full_name)} (${App.escapeHtml(e.department)})</option>`
        ).join('');
    return employees;
}

async function fetchAllTeamLeadersOptions(selectEl, placeholder = 'Select Team Leader', includeUnassigned = false) {
    if (!selectEl) return [];
    const res = await App.api('api/admin/team-leaders.php?all=1');
    const leaders = res.data.team_leaders || [];
    let html = `<option value="">${App.escapeHtml(placeholder)}</option>`;
    if (includeUnassigned) {
        html += '<option value="unassigned">Unassigned</option>';
    }
    html += leaders.map((l) =>
        `<option value="${l.user_id}">${App.escapeHtml(l.leader_code)} — ${App.escapeHtml(l.full_name)} (${App.escapeHtml(l.department)})</option>`
    ).join('');
    selectEl.innerHTML = html;
    return leaders;
}

/* --------------------------------------------------------------------------
   Shared Approval / Rejection / Setup Link Modals (Dashboard & Accounts Page)
   -------------------------------------------------------------------------- */
function bindApprovalModals(onComplete) {
    const approveModal = document.getElementById('approveAccountModal');
    const approveForm = document.getElementById('approveAccountForm');
    const approveTlSelect = document.getElementById('approveTeamLeaderId');
    const approveTlWrap = document.getElementById('approveTeamLeaderWrap');
    const confirmApproveBtn = document.getElementById('confirmApproveBtn');

    const rejectModal = document.getElementById('rejectAccountModal');
    const rejectForm = document.getElementById('rejectAccountForm');
    const confirmRejectBtn = document.getElementById('confirmRejectBtn');

    const setupModal = document.getElementById('setupLinkModal');
    const setupInput = document.getElementById('setupLinkInput');
    const copySetupBtn = document.getElementById('copySetupLinkBtn');

    document.querySelectorAll('[data-close-approve]').forEach((b) => {
        b.addEventListener('click', () => { if (approveModal) approveModal.hidden = true; });
    });
    document.querySelectorAll('[data-close-reject]').forEach((b) => {
        b.addEventListener('click', () => { if (rejectModal) rejectModal.hidden = true; });
    });
    document.querySelectorAll('[data-close-setup-link]').forEach((b) => {
        b.addEventListener('click', () => { if (setupModal) setupModal.hidden = true; });
    });

    if (copySetupBtn && setupInput) {
        copySetupBtn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(setupInput.value);
                App.toast('Setup link copied to clipboard.');
            } catch (e) {
                setupInput.select();
                document.execCommand('copy');
                App.toast('Setup link copied.');
            }
        });
    }

    if (approveTlSelect) {
        fetchAllTeamLeadersOptions(approveTlSelect, 'Unassigned');
    }

    if (approveForm) {
        approveForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const userId = Number(document.getElementById('approveUserId').value);
            const role = document.getElementById('approveUserRole').value;
            confirmApproveBtn.disabled = true;
            confirmApproveBtn.textContent = 'Approving...';

            try {
                const res = await App.api('api/admin/accounts.php', {
                    method: 'PUT',
                    body: {
                        action: 'approve',
                        user_id: userId,
                        code: document.getElementById('approveCode').value.trim(),
                        department: document.getElementById('approveDepartment').value.trim() || 'General',
                        team_leader_id: role === 'employee' && approveTlSelect && approveTlSelect.value
                            ? Number(approveTlSelect.value)
                            : null,
                    },
                });
                App.toast(res.message);
                approveModal.hidden = true;
                if (res.data && res.data.setup_link && setupModal && setupInput) {
                    setupInput.value = res.data.setup_link;
                    setupModal.hidden = false;
                }
                if (onComplete) onComplete();
            } catch (err) {
                App.toast(err.message, 'error');
            } finally {
                confirmApproveBtn.disabled = false;
                confirmApproveBtn.textContent = 'Approve & Send Email';
            }
        });
    }

    if (rejectForm) {
        rejectForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const userId = Number(document.getElementById('rejectUserId').value);
            confirmRejectBtn.disabled = true;
            confirmRejectBtn.textContent = 'Rejecting...';

            try {
                const res = await App.api('api/admin/accounts.php', {
                    method: 'PUT',
                    body: {
                        action: 'reject',
                        user_id: userId,
                        reason: document.getElementById('rejectReason').value.trim(),
                    },
                });
                App.toast(res.message);
                rejectModal.hidden = true;
                if (onComplete) onComplete();
            } catch (err) {
                App.toast(err.message, 'error');
            } finally {
                confirmRejectBtn.disabled = false;
                confirmRejectBtn.textContent = 'Reject Request';
            }
        });
    }

    return {
        openApprove(user) {
            if (!approveModal) return;
            document.getElementById('approveUserId').value = user.user_id;
            document.getElementById('approveUserRole').value = user.role;
            document.getElementById('approveCode').value = '';
            document.getElementById('approveDepartment').value = user.department || 'General';
            document.getElementById('approveUserSummary').innerHTML =
                `Approve <strong>${App.escapeHtml(user.full_name)}</strong> (${App.escapeHtml(user.email)}) as <strong>${user.role === 'team_leader' ? 'Team Leader' : 'Employee'}</strong>?`;
            if (approveTlWrap) approveTlWrap.hidden = user.role !== 'employee';
            approveModal.hidden = false;
        },
        openReject(user) {
            if (!rejectModal) return;
            document.getElementById('rejectUserId').value = user.user_id;
            document.getElementById('rejectReason').value = '';
            document.getElementById('rejectUserSummary').innerHTML =
                `Reject registration request from <strong>${App.escapeHtml(user.full_name)}</strong> (${App.escapeHtml(user.email)})?`;
            rejectModal.hidden = false;
        },
        showSetupLink(link) {
            if (setupModal && setupInput && link) {
                setupInput.value = link;
                setupModal.hidden = false;
            }
        },
    };
}

/* --------------------------------------------------------------------------
   1. Admin Dashboard
   -------------------------------------------------------------------------- */
async function initAdminDashboard() {
    let lastCharts = null;

    const modals = bindApprovalModals(() => loadDashboard());

    function renderCharts() {
        if (!lastCharts) return;
        DashboardCharts.drawDonutChart(
            document.getElementById('taskStatusChart'),
            document.getElementById('taskStatusLegend'),
            lastCharts.task_status
        );
        DashboardCharts.drawWeeklyAttendanceChart(
            document.getElementById('weeklyAttendanceChart'),
            lastCharts.weekly_attendance
        );
    }

    window.addEventListener('wp:themechange', renderCharts);

    async function loadDashboard() {
        try {
            const res = await App.api('api/admin/dashboard.php');
            const { kpis, charts, recent_activities, recent_tasks, registration_requests } = res.data;

            document.getElementById('kpiTotalEmployees').textContent = kpis.total_employees;
            const tlKpiEl = document.getElementById('kpiTotalTeamLeaders');
            if (tlKpiEl) tlKpiEl.textContent = kpis.total_team_leaders ?? 0;
            document.getElementById('kpiPresentToday').textContent = kpis.present_today;
            document.getElementById('kpiLateBreakdown').textContent = `${kpis.on_time_today} on-time, ${kpis.late_today} late`;
            document.getElementById('kpiAbsentToday').textContent = kpis.absent_today;
            document.getElementById('kpiTotalTasks').textContent = kpis.total_tasks;
            document.getElementById('kpiInProgressMeta').textContent = `${kpis.in_progress_tasks} in progress`;
            document.getElementById('kpiPendingTasks').textContent = kpis.pending_tasks;
            document.getElementById('kpiOverdueMeta').textContent = `${kpis.overdue_tasks} overdue`;
            document.getElementById('kpiCompletedTasks').textContent = kpis.completed_tasks;

            lastCharts = charts;
            renderCharts();

            const prioBox = document.getElementById('priorityBreakdownPills');
            if (prioBox) {
                prioBox.innerHTML = `
                    <span class="badge badge-danger">High Priority: ${charts.task_priority.High || 0}</span>
                    <span class="badge badge-warning">Medium Priority: ${charts.task_priority.Medium || 0}</span>
                    <span class="badge badge-info">Low Priority: ${charts.task_priority.Low || 0}</span>
                `;
            }

            // Registration Requests Section
            const reqBadge = document.getElementById('dashPendingReqBadge');
            const reqBody = document.getElementById('dashRegRequestsBody');
            if (reqBadge) {
                const cnt = Number(kpis.pending_requests || 0);
                reqBadge.textContent = `${cnt} Pending`;
                reqBadge.className = `badge ${cnt > 0 ? 'badge-warning' : 'badge-neutral'}`;
            }
            if (reqBody) {
                const reqs = registration_requests || [];
                if (!reqs.length) {
                    reqBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No pending registration requests.</td></tr>';
                } else {
                    reqBody.innerHTML = reqs.map((r) => `
                        <tr>
                            <td>
                                <strong>${App.escapeHtml(r.full_name)}</strong>
                                <div class="text-muted" style="font-size:12px;">${App.escapeHtml(r.email)}</div>
                            </td>
                            <td>${App.escapeHtml(r.phone || '--')}</td>
                            <td>${r.role === 'team_leader'
                                ? '<span class="badge badge-warning">Team Leader</span>'
                                : '<span class="badge badge-info">Employee</span>'}</td>
                            <td>${App.escapeHtml(r.designation || '--')}</td>
                            <td>${App.formatDateTime(r.created_at)}</td>
                            <td class="text-right">
                                <div class="table-actions">
                                    <button type="button" class="btn btn-sm btn-success" data-dash-approve="${r.user_id}">Approve</button>
                                    <button type="button" class="btn btn-sm btn-danger" data-dash-reject="${r.user_id}">Reject</button>
                                </div>
                            </td>
                        </tr>
                    `).join('');

                    reqBody.querySelectorAll('[data-dash-approve]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            const uid = Number(btn.getAttribute('data-dash-approve'));
                            const target = reqs.find((x) => Number(x.user_id) === uid);
                            if (target) modals.openApprove(target);
                        });
                    });
                    reqBody.querySelectorAll('[data-dash-reject]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            const uid = Number(btn.getAttribute('data-dash-reject'));
                            const target = reqs.find((x) => Number(x.user_id) === uid);
                            if (target) modals.openReject(target);
                        });
                    });
                }
            }

            const actList = document.getElementById('recentActivitiesList');
            if (!recent_activities.length) {
                actList.innerHTML = '<li class="text-muted">No recent activities recorded yet.</li>';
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

            const tasksBody = document.getElementById('recentTasksBody');
            if (!recent_tasks.length) {
                tasksBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No tasks assigned yet.</td></tr>';
            } else {
                tasksBody.innerHTML = recent_tasks.map((t) => `
                    <tr>
                        <td>
                            <strong>${App.escapeHtml(t.title)}</strong>
                            <div class="text-muted" style="font-size:12px;">Due: ${App.escapeHtml(t.deadline)}</div>
                        </td>
                        <td>${App.escapeHtml(t.employee_name)}</td>
                        <td>${App.statusBadge(t.priority)}</td>
                        <td>${App.statusBadge(t.status)}</td>
                    </tr>
                `).join('');
            }
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    loadDashboard();
}

/* --------------------------------------------------------------------------
   2. Employee Management List
   -------------------------------------------------------------------------- */
function initEmployeesList() {
    const searchInput = document.getElementById('empSearchInput');
    const deptFilter = document.getElementById('empDepartmentFilter');
    const tlFilter = document.getElementById('empTeamLeaderFilter');
    const resetBtn = document.getElementById('empResetFilterBtn');
    const tbody = document.getElementById('employeesTableBody');
    const paginationEl = document.getElementById('employeesPagination');
    const totalLabel = document.getElementById('empTotalLabel');

    let currentPage = 1;
    let deptLoaded = false;

    if (tlFilter) {
        fetchAllTeamLeadersOptions(tlFilter, 'All Team Leaders', true);
    }

    async function loadEmployees(page = 1) {
        currentPage = page;
        const params = new URLSearchParams({
            page: String(page),
            limit: '10',
            search: searchInput.value.trim(),
            department: deptFilter.value,
            team_leader_id: tlFilter ? tlFilter.value : '',
        });

        try {
            const res = await App.api(`api/admin/employees.php?${params.toString()}`);
            const { employees, departments, pagination } = res.data;

            if (!deptLoaded) {
                deptFilter.innerHTML = '<option value="">All Departments</option>' +
                    departments.map((d) => `<option value="${App.escapeHtml(d)}">${App.escapeHtml(d)}</option>`).join('');
                deptLoaded = true;
            }

            totalLabel.textContent = `${pagination.total} employee${pagination.total === 1 ? '' : 's'}`;

            if (!employees.length) {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted">No matching employees found.</td></tr>';
            } else {
                tbody.innerHTML = employees.map((e) => `
                    <tr>
                        <td><strong>${App.escapeHtml(e.employee_code)}</strong></td>
                        <td>${App.escapeHtml(e.full_name)}</td>
                        <td>
                            <div>${App.escapeHtml(e.email)}</div>
                            <div class="text-muted" style="font-size:12px;">${App.escapeHtml(e.phone)}</div>
                        </td>
                        <td>${App.escapeHtml(e.designation)}</td>
                        <td><span class="badge badge-neutral">${App.escapeHtml(e.department)}</span></td>
                        <td>${e.team_leader_name
                            ? `<span class="badge badge-info">${App.escapeHtml(e.team_leader_name)}</span>`
                            : '<span class="text-muted">Unassigned</span>'}</td>
                        <td>${App.escapeHtml(e.joining_date)}</td>
                        <td>${accountStatusBadge(e.account_status || (Number(e.is_active) === 1 ? 'Active' : 'Blocked'))}</td>
                        <td class="text-right">
                            <div class="table-actions">
                                <a href="${App.url(`admin/attendance.php?employee_id=${e.id}`)}" class="btn btn-sm btn-outline">Attendance</a>
                                <a href="${App.url(`admin/edit-employee.php?id=${e.id}`)}" class="btn btn-sm btn-secondary">Edit</a>
                                ${e.account_status === 'Active'
                                    ? `<button type="button" class="btn btn-sm btn-danger" data-toggle-emp-status="block" data-user-id="${e.user_id}" data-emp-name="${App.escapeHtml(e.full_name)}">Block</button>`
                                    : (e.account_status === 'Blocked'
                                        ? `<button type="button" class="btn btn-sm btn-success" data-toggle-emp-status="reactivate" data-user-id="${e.user_id}" data-emp-name="${App.escapeHtml(e.full_name)}">Reactivate</button>`
                                        : '')}
                            </div>
                        </td>
                    </tr>
                `).join('');

                tbody.querySelectorAll('[data-toggle-emp-status]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        const action = btn.getAttribute('data-toggle-emp-status');
                        const userId = Number(btn.getAttribute('data-user-id'));
                        const empName = btn.getAttribute('data-emp-name');
                        const isBlock = action === 'block';
                        const ok = await App.confirmDialog(
                            isBlock
                                ? `Block "${empName}"? They will not be able to log in, while all attendance and task history will be preserved.`
                                : `Reactivate "${empName}" so they can log in again?`,
                            isBlock ? 'Block Employee Account' : 'Reactivate Account',
                            isBlock ? 'Block Account' : 'Reactivate'
                        );
                        if (!ok) return;

                        try {
                            const res = await App.api('api/admin/accounts.php', {
                                method: 'PUT',
                                body: { action, user_id: userId },
                            });
                            App.toast(res.message);
                            loadEmployees(currentPage);
                        } catch (err) {
                            App.toast(err.message, 'error');
                        }
                    });
                });
            }

            App.renderPagination(paginationEl, pagination, loadEmployees);
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    let searchTimer;
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadEmployees(1), 250);
    });
    deptFilter.addEventListener('change', () => loadEmployees(1));
    if (tlFilter) tlFilter.addEventListener('change', () => loadEmployees(1));
    resetBtn.addEventListener('click', () => {
        searchInput.value = '';
        deptFilter.value = '';
        if (tlFilter) tlFilter.value = '';
        loadEmployees(1);
    });

    loadEmployees(1);
}

/* --------------------------------------------------------------------------
   3. Add Employee
   -------------------------------------------------------------------------- */
function initAddEmployee() {
    const form = document.getElementById('addEmployeeForm');
    const saveBtn = document.getElementById('saveEmployeeBtn');
    const tlSelect = document.getElementById('teamLeaderId');
    const deptSelect = document.getElementById('department');
    const passwordInput = document.getElementById('password');

    if (passwordInput) {
        passwordInput.value = '';
        setTimeout(() => {
            if (!passwordInput.matches(':focus')) {
                passwordInput.value = '';
            }
        }, 100);
    }

    if (deptSelect) {
        App.api('api/admin/employees.php?limit=1').then((res) => {
            const departments = (res.data && res.data.departments) ? res.data.departments : [];
            deptSelect.innerHTML = '<option value="">Select Department</option>' +
                departments.map((d) => `<option value="${App.escapeHtml(d)}">${App.escapeHtml(d)}</option>`).join('');
            deptSelect.value = '';
        }).catch(() => {});
    }

    if (tlSelect) {
        fetchAllTeamLeadersOptions(tlSelect, 'Unassigned (Optional)');
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const payload = {
            employee_code: document.getElementById('employeeCode').value.trim(),
            full_name: document.getElementById('fullName').value.trim(),
            email: document.getElementById('email').value.trim(),
            phone: document.getElementById('phone').value.trim(),
            designation: document.getElementById('designation').value.trim(),
            department: document.getElementById('department').value.trim(),
            joining_date: document.getElementById('joiningDate').value,
            team_leader_id: tlSelect && tlSelect.value ? Number(tlSelect.value) : null,
            password: document.getElementById('password').value,
        };

        if (!payload.employee_code || !payload.full_name || !payload.email || !payload.phone ||
            !payload.designation || !payload.department || !payload.joining_date || !payload.password) {
            App.toast('Please fill in all required employee fields.', 'error');
            return;
        }
        if (payload.password.length < 6) {
            App.toast('Initial password must be at least 6 characters.', 'error');
            return;
        }

        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';

        try {
            const res = await App.api('api/admin/employees.php', {
                method: 'POST',
                body: payload,
            });
            App.toast(res.message);
            setTimeout(() => {
                window.location.href = App.url('admin/employees.php');
            }, 700);
        } catch (err) {
            App.toast(err.message, 'error');
            saveBtn.disabled = false;
            saveBtn.textContent = 'Save Employee';
        }
    });
}

/* --------------------------------------------------------------------------
   4. Edit Employee
   -------------------------------------------------------------------------- */
async function initEditEmployee() {
    const root = document.getElementById('editEmployeePageRoot');
    const empId = Number(root.getAttribute('data-employee-id'));
    const form = document.getElementById('editEmployeeForm');
    const alertBox = document.getElementById('editEmployeeAlert');
    const saveBtn = document.getElementById('updateEmployeeBtn');

    const tlSelect = document.getElementById('editTeamLeaderId');

    if (!empId) {
        alertBox.textContent = 'No employee ID was specified.';
        alertBox.hidden = false;
        form.hidden = true;
        return;
    }

    try {
        if (tlSelect) {
            await fetchAllTeamLeadersOptions(tlSelect, 'Unassigned');
        }
        const res = await App.api(`api/admin/employees.php?id=${empId}`);
        const emp = res.data.employee;
        document.getElementById('editEmployeeCode').value = emp.employee_code;
        document.getElementById('editFullName').value = emp.full_name;
        document.getElementById('editEmail').value = emp.email;
        document.getElementById('editPhone').value = emp.phone;
        document.getElementById('editDesignation').value = emp.designation;
        document.getElementById('editDepartment').value = emp.department;
        document.getElementById('editJoiningDate').value = emp.joining_date;
        document.getElementById('editIsActive').value = String(emp.is_active);
        if (tlSelect) tlSelect.value = emp.team_leader_id ? String(emp.team_leader_id) : '';
    } catch (err) {
        alertBox.textContent = err.message;
        alertBox.hidden = false;
        form.hidden = true;
        return;
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = {
            id: empId,
            employee_code: document.getElementById('editEmployeeCode').value.trim(),
            full_name: document.getElementById('editFullName').value.trim(),
            email: document.getElementById('editEmail').value.trim(),
            phone: document.getElementById('editPhone').value.trim(),
            designation: document.getElementById('editDesignation').value.trim(),
            department: document.getElementById('editDepartment').value.trim(),
            joining_date: document.getElementById('editJoiningDate').value,
            is_active: Number(document.getElementById('editIsActive').value),
            team_leader_id: tlSelect && tlSelect.value ? Number(tlSelect.value) : null,
            password: document.getElementById('editPassword').value,
        };

        saveBtn.disabled = true;
        saveBtn.textContent = 'Updating...';

        try {
            const res = await App.api('api/admin/employees.php', {
                method: 'PUT',
                body: payload,
            });
            App.toast(res.message);
            setTimeout(() => {
                window.location.href = App.url('admin/employees.php');
            }, 700);
        } catch (err) {
            App.toast(err.message, 'error');
            saveBtn.disabled = false;
            saveBtn.textContent = 'Save Changes';
        }
    });
}

/* --------------------------------------------------------------------------
   5. Attendance Management (Daily + Individual History)
   -------------------------------------------------------------------------- */
function initAdminAttendance() {
    const root = document.getElementById('adminAttendanceRoot');
    const preselectEmpId = Number(root.getAttribute('data-preselect-employee') || 0);
    const tabs = document.querySelectorAll('[data-att-tab]');
    const dailyView = document.getElementById('dailyAttendanceView');
    const historyView = document.getElementById('historyAttendanceView');

    const dateInput = document.getElementById('attDateInput');
    const searchInput = document.getElementById('attSearchInput');
    const deptFilter = document.getElementById('attDepartmentFilter');
    const statusFilter = document.getElementById('attStatusFilter');
    const dailyBody = document.getElementById('attDailyTableBody');
    const dailyPagination = document.getElementById('attDailyPagination');

    const historyEmpSelect = document.getElementById('historyEmployeeSelect');
    const historyFrom = document.getElementById('historyFromDate');
    const historyTo = document.getElementById('historyToDate');
    const historyStatus = document.getElementById('historyStatusFilter');
    const loadHistoryBtn = document.getElementById('loadHistoryBtn');
    const historySection = document.getElementById('historyResultSection');
    const historyBody = document.getElementById('attHistoryTableBody');
    const historyPagination = document.getElementById('attHistoryPagination');

    let deptLoaded = false;

    function switchTab(tabName) {
        tabs.forEach((t) => t.classList.toggle('active', t.getAttribute('data-att-tab') === tabName));
        dailyView.hidden = tabName !== 'daily';
        historyView.hidden = tabName !== 'history';
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => switchTab(tab.getAttribute('data-att-tab')));
    });

    async function loadDaily(page = 1) {
        const params = new URLSearchParams({
            mode: 'daily',
            date: dateInput.value,
            search: searchInput.value.trim(),
            department: deptFilter.value,
            status: statusFilter.value,
            page: String(page),
            limit: '10',
        });

        try {
            const res = await App.api(`api/admin/attendance.php?${params.toString()}`);
            const { records, summary, departments, pagination } = res.data;

            document.getElementById('attDailyTotal').textContent = summary.total_employees;
            document.getElementById('attDailyPresent').textContent = summary.present_count;
            document.getElementById('attDailyLate').textContent = summary.late_count;
            document.getElementById('attDailyAbsent').textContent = summary.absent_count;

            if (!deptLoaded) {
                deptFilter.innerHTML = '<option value="">All Departments</option>' +
                    departments.map((d) => `<option value="${App.escapeHtml(d)}">${App.escapeHtml(d)}</option>`).join('');
                deptLoaded = true;
            }

            if (!records.length) {
                dailyBody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">No attendance records found.</td></tr>';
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
                            <button type="button" class="btn btn-sm btn-outline" data-view-emp-hist="${r.employee_id}">
                                View History
                            </button>
                        </td>
                    </tr>
                `).join('');

                dailyBody.querySelectorAll('[data-view-emp-hist]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        historyEmpSelect.value = btn.getAttribute('data-view-emp-hist');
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
        const empId = historyEmpSelect.value;
        if (!empId) {
            App.toast('Please select an employee first.', 'error');
            return;
        }

        const params = new URLSearchParams({
            mode: 'history',
            employee_id: empId,
            from_date: historyFrom.value,
            to_date: historyTo.value,
            status: historyStatus.value,
            page: String(page),
            limit: '10',
        });

        try {
            const res = await App.api(`api/admin/attendance.php?${params.toString()}`);
            const { employee, records, summary, pagination } = res.data;

            historySection.hidden = false;
            document.getElementById('historyEmployeeHeading').textContent =
                `${employee.full_name} (${employee.employee_code}) — ${employee.department}`;
            document.getElementById('histTotalDays').textContent = summary.total_days;
            document.getElementById('histPresentDays').textContent = summary.present_days;
            document.getElementById('histLateDays').textContent = summary.late_days;
            document.getElementById('histAbsentDays').textContent = summary.absent_days;

            if (!records.length) {
                historyBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No logged attendance records for this filter.</td></tr>';
            } else {
                historyBody.innerHTML = records.map((r) => `
                    <tr>
                        <td><strong>${App.escapeHtml(r.attendance_date)}</strong></td>
                        <td>${App.formatTime(r.check_in_time)}</td>
                        <td>${App.formatTime(r.check_out_time)}</td>
                        <td>${App.statusBadge(r.status)}</td>
                    </tr>
                `).join('');
            }

            App.renderPagination(historyPagination, pagination, loadHistory);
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
    deptFilter.addEventListener('change', () => loadDaily(1));
    statusFilter.addEventListener('change', () => loadDaily(1));
    loadHistoryBtn.addEventListener('click', () => loadHistory(1));

    fetchAllEmployeesOptions(historyEmpSelect, 'Select an employee...').then(() => {
        if (preselectEmpId > 0) {
            historyEmpSelect.value = String(preselectEmpId);
            switchTab('history');
            loadHistory(1);
        }
    });

    loadDaily(1);
}

/* --------------------------------------------------------------------------
   6. Assign Task
   -------------------------------------------------------------------------- */
function initAssignTask() {
    const form = document.getElementById('assignTaskForm');
    const typeSelect = document.getElementById('taskAssigneeType');
    const empGroup = document.getElementById('taskEmployeeGroup');
    const tlGroup = document.getElementById('taskTeamLeaderGroup');
    const empSelect = document.getElementById('taskEmployeeId');
    const tlSelect = document.getElementById('taskTeamLeaderId');
    const submitBtn = document.getElementById('assignTaskBtn');

    fetchAllEmployeesOptions(empSelect, 'Select Employee');
    if (tlSelect) fetchAllTeamLeadersOptions(tlSelect, 'Select Team Leader');

    if (typeSelect) {
        typeSelect.addEventListener('change', () => {
            const isLeader = typeSelect.value === 'team_leader';
            if (empGroup) empGroup.hidden = isLeader;
            if (tlGroup) tlGroup.hidden = !isLeader;
        });
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const assigneeType = typeSelect ? typeSelect.value : 'employee';
        const payload = {
            title: document.getElementById('taskTitle').value.trim(),
            assignee_type: assigneeType,
            employee_id: assigneeType === 'employee' ? Number(empSelect.value) : null,
            team_leader_id: assigneeType === 'team_leader' && tlSelect ? Number(tlSelect.value) : null,
            priority: document.getElementById('taskPriority').value,
            deadline: document.getElementById('taskDeadline').value,
            description: document.getElementById('taskDescription').value.trim(),
            instructions: document.getElementById('taskInstructions').value.trim(),
        };

        const hasTarget = assigneeType === 'team_leader' ? Boolean(payload.team_leader_id) : Boolean(payload.employee_id);
        if (!payload.title || !hasTarget || !payload.deadline || !payload.description) {
            App.toast('Please complete all required task fields.', 'error');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Assigning...';

        try {
            const res = await App.api('api/admin/tasks.php', {
                method: 'POST',
                body: payload,
            });
            App.toast(res.message);
            setTimeout(() => {
                window.location.href = App.url('admin/tasks.php');
            }, 700);
        } catch (err) {
            App.toast(err.message, 'error');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Assign Task';
        }
    });
}

/* --------------------------------------------------------------------------
   7. Task Management (List, Edit Modal, Delete)
   -------------------------------------------------------------------------- */
function initAdminTasks() {
    const searchInput = document.getElementById('taskSearchInput');
    const empFilter = document.getElementById('taskEmployeeFilter');
    const prioFilter = document.getElementById('taskPriorityFilter');
    const statusFilter = document.getElementById('taskStatusFilter');
    const resetBtn = document.getElementById('taskResetFilterBtn');
    const tbody = document.getElementById('adminTasksTableBody');
    const paginationEl = document.getElementById('adminTasksPagination');

    const editModal = document.getElementById('editTaskModal');
    const editForm = document.getElementById('editTaskForm');
    const editTypeSelect = document.getElementById('editTaskAssigneeType');
    const editEmpWrap = document.getElementById('editTaskEmpWrap');
    const editTlWrap = document.getElementById('editTaskTlWrap');
    const editEmpSelect = document.getElementById('editTaskEmployeeId');
    const editTlSelect = document.getElementById('editTaskTeamLeaderId');
    const saveEditBtn = document.getElementById('saveEditTaskBtn');

    let currentPage = 1;

    fetchAllEmployeesOptions(empFilter, 'All Employees');
    fetchAllEmployeesOptions(editEmpSelect, 'Select Employee');
    if (editTlSelect) fetchAllTeamLeadersOptions(editTlSelect, 'Select Team Leader');

    if (editTypeSelect) {
        editTypeSelect.addEventListener('change', () => {
            const isTl = editTypeSelect.value === 'team_leader';
            if (editEmpWrap) editEmpWrap.hidden = isTl;
            if (editTlWrap) editTlWrap.hidden = !isTl;
        });
    }

    document.querySelectorAll('[data-close-edit-task]').forEach((btn) => {
        btn.addEventListener('click', () => {
            editModal.hidden = true;
        });
    });

    async function loadTasks(page = 1) {
        currentPage = page;
        const params = new URLSearchParams({
            page: String(page),
            limit: '10',
            search: searchInput.value.trim(),
            employee_id: empFilter.value,
            priority: prioFilter.value,
            status: statusFilter.value,
        });

        try {
            const res = await App.api(`api/admin/tasks.php?${params.toString()}`);
            const { tasks, pagination } = res.data;

            if (!tasks.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No tasks found matching your filters.</td></tr>';
            } else {
                tbody.innerHTML = tasks.map((t) => `
                    <tr>
                        <td>
                            <strong>${App.escapeHtml(t.title)}</strong>
                            ${Number(t.is_overdue) === 1 ? '<span class="badge badge-danger" style="margin-left:6px;">Overdue</span>' : ''}
                            <div class="text-muted" style="font-size:12px;">${App.escapeHtml(t.description.slice(0, 70))}${t.description.length > 70 ? '...' : ''}</div>
                        </td>
                        <td>
                            <div>
                                ${App.escapeHtml(t.employee_name)}
                                ${t.assignee_type === 'team_leader' ? '<span class="badge badge-warning" style="margin-left:4px;">Team Leader</span>' : ''}
                            </div>
                            <div class="text-muted" style="font-size:12px;">${App.escapeHtml(t.employee_code)} &bull; By: ${App.escapeHtml(t.assigned_by_name || 'Admin')}</div>
                        </td>
                        <td>${App.statusBadge(t.priority)}</td>
                        <td>${App.escapeHtml(t.deadline)}</td>
                        <td>${App.statusBadge(t.status)}</td>
                        <td class="text-right">
                            <div class="table-actions">
                                <button type="button" class="btn btn-sm btn-secondary" data-edit-task="${t.assignment_id}">Edit</button>
                                <button type="button" class="btn btn-sm btn-danger" data-delete-task="${t.assignment_id}" data-task-title="${App.escapeHtml(t.title)}">Delete</button>
                            </div>
                        </td>
                    </tr>
                `).join('');

                tbody.querySelectorAll('[data-edit-task]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        const id = btn.getAttribute('data-edit-task');
                        try {
                            const detail = await App.api(`api/admin/tasks.php?id=${id}`);
                            const t = detail.data.task;
                            document.getElementById('editTaskAssignmentId').value = t.assignment_id;
                            document.getElementById('editTaskTitle').value = t.title;
                            if (editTypeSelect) {
                                editTypeSelect.value = t.assignee_type || 'employee';
                                const isTl = editTypeSelect.value === 'team_leader';
                                if (editEmpWrap) editEmpWrap.hidden = isTl;
                                if (editTlWrap) editTlWrap.hidden = !isTl;
                            }
                            document.getElementById('editTaskEmployeeId').value = t.employee_id || '';
                            if (editTlSelect) editTlSelect.value = t.team_leader_id || '';
                            document.getElementById('editTaskPriority').value = t.priority;
                            document.getElementById('editTaskDeadline').value = t.deadline;
                            document.getElementById('editTaskStatus').value = t.status;
                            document.getElementById('editTaskDescription').value = t.description;
                            document.getElementById('editTaskInstructions').value = t.instructions || '';
                            editModal.hidden = false;
                        } catch (err) {
                            App.toast(err.message, 'error');
                        }
                    });
                });

                tbody.querySelectorAll('[data-delete-task]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        const id = btn.getAttribute('data-delete-task');
                        const title = btn.getAttribute('data-task-title');
                        const ok = await App.confirmDialog(
                            `Delete task "${title}"? This action cannot be undone.`,
                            'Delete Task',
                            'Delete'
                        );
                        if (!ok) return;

                        try {
                            const delRes = await App.api(`api/admin/tasks.php?id=${id}`, { method: 'DELETE' });
                            App.toast(delRes.message);
                            loadTasks(currentPage);
                        } catch (err) {
                            App.toast(err.message, 'error');
                        }
                    });
                });
            }

            App.renderPagination(paginationEl, pagination, loadTasks);
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    editForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        saveEditBtn.disabled = true;
        saveEditBtn.textContent = 'Saving...';

        try {
            const assigneeType = editTypeSelect ? editTypeSelect.value : 'employee';
            const res = await App.api('api/admin/tasks.php', {
                method: 'PUT',
                body: {
                    action: 'update',
                    assignment_id: Number(document.getElementById('editTaskAssignmentId').value),
                    title: document.getElementById('editTaskTitle').value.trim(),
                    assignee_type: assigneeType,
                    employee_id: assigneeType === 'employee' ? Number(document.getElementById('editTaskEmployeeId').value) : null,
                    team_leader_id: assigneeType === 'team_leader' && editTlSelect ? Number(editTlSelect.value) : null,
                    priority: document.getElementById('editTaskPriority').value,
                    deadline: document.getElementById('editTaskDeadline').value,
                    status: document.getElementById('editTaskStatus').value,
                    description: document.getElementById('editTaskDescription').value.trim(),
                    instructions: document.getElementById('editTaskInstructions').value.trim(),
                },
            });
            App.toast(res.message);
            editModal.hidden = true;
            loadTasks(currentPage);
        } catch (err) {
            App.toast(err.message, 'error');
        } finally {
            saveEditBtn.disabled = false;
            saveEditBtn.textContent = 'Save Changes';
        }
    });

    let timer;
    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => loadTasks(1), 250);
    });
    empFilter.addEventListener('change', () => loadTasks(1));
    prioFilter.addEventListener('change', () => loadTasks(1));
    statusFilter.addEventListener('change', () => loadTasks(1));
    resetBtn.addEventListener('click', () => {
        searchInput.value = '';
        empFilter.value = '';
        prioFilter.value = '';
        statusFilter.value = '';
        loadTasks(1);
    });

    loadTasks(1);
}

/* --------------------------------------------------------------------------
   8. Task Progress Monitoring & Completed Task Review
   -------------------------------------------------------------------------- */
function initTaskMonitoring() {
    const searchInput = document.getElementById('monSearchInput');
    const statusFilter = document.getElementById('monStatusFilter');
    const presetFilter = document.getElementById('monViewPreset');
    const tbody = document.getElementById('monitoringTableBody');
    const paginationEl = document.getElementById('monitoringPagination');
    const inspectModal = document.getElementById('inspectTaskModal');
    const inspectBody = document.getElementById('inspectModalBody');

    let currentPage = 1;

    document.querySelectorAll('[data-close-inspect]').forEach((btn) => {
        btn.addEventListener('click', () => {
            inspectModal.hidden = true;
        });
    });

    async function loadMonitoring(page = 1) {
        currentPage = page;
        const params = new URLSearchParams({
            page: String(page),
            limit: '10',
            search: searchInput.value.trim(),
            status: statusFilter.value,
        });

        const preset = presetFilter.value;
        if (preset === 'overdue') params.set('overdue', '1');
        if (preset === 'awaiting_review') params.set('reviewed', '0');
        if (preset === 'reviewed') params.set('reviewed', '1');

        try {
            const res = await App.api(`api/admin/tasks.php?${params.toString()}`);
            const { tasks, summary, pagination } = res.data;

            document.getElementById('monPendingCount').textContent = summary.pending;
            document.getElementById('monProgressCount').textContent = summary.in_progress;
            document.getElementById('monCompletedCount').textContent = summary.completed;
            document.getElementById('monOverdueReviewCount').textContent =
                `${summary.overdue} / ${summary.awaiting_review}`;

            if (!tasks.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No tasks match your filter.</td></tr>';
            } else {
                tbody.innerHTML = tasks.map((t) => {
                    let reviewBadge = '<span class="badge badge-neutral">N/A</span>';
                    if (t.status === 'Completed') {
                        reviewBadge = t.reviewed_at
                            ? '<span class="badge badge-success">Reviewed</span>'
                            : '<span class="badge badge-warning">Awaiting Review</span>';
                    }
                    return `
                        <tr>
                            <td>
                                <strong>${App.escapeHtml(t.title)}</strong>
                                <div class="mt-12" style="margin-top:4px;">${App.statusBadge(t.priority)}</div>
                            </td>
                            <td>
                                <div>${App.escapeHtml(t.employee_name)}</div>
                                <div class="text-muted" style="font-size:12px;">${App.escapeHtml(t.department)}</div>
                            </td>
                            <td>
                                ${App.escapeHtml(t.deadline)}
                                ${Number(t.is_overdue) === 1 ? '<div><span class="badge badge-danger">Overdue</span></div>' : ''}
                            </td>
                            <td>${App.statusBadge(t.status)}</td>
                            <td>${reviewBadge}</td>
                            <td class="text-right">
                                <button type="button" class="btn btn-sm btn-primary" data-inspect-task="${t.assignment_id}">
                                    Inspect &amp; Review
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');

                tbody.querySelectorAll('[data-inspect-task]').forEach((btn) => {
                    btn.addEventListener('click', () => openInspectModal(btn.getAttribute('data-inspect-task')));
                });
            }

            App.renderPagination(paginationEl, pagination, loadMonitoring);
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    async function openInspectModal(assignmentId) {
        inspectBody.innerHTML = '<p class="text-muted">Loading task progress...</p>';
        inspectModal.hidden = false;

        try {
            const res = await App.api(`api/admin/tasks.php?id=${assignmentId}`);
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
            if (task.status === 'Completed') {
                if (task.reviewed_at) {
                    reviewHtml = `
                        <div class="alert alert-success mt-16">
                            <strong>Reviewed by ${App.escapeHtml(task.reviewed_by_name || 'Admin')}</strong> on ${App.formatDateTime(task.reviewed_at)}
                            <div style="margin-top:4px;">Note: ${App.escapeHtml(task.review_note || 'Approved')}</div>
                        </div>
                    `;
                } else {
                    reviewHtml = `
                        <form id="reviewCompletedTaskForm" class="mt-20">
                            <div class="form-group">
                                <label for="adminReviewNote" class="form-label">Admin Review Remarks</label>
                                <textarea id="adminReviewNote" class="form-control" rows="2" placeholder="Add verification comments for this completed task..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-success">Mark Completed Task as Reviewed</button>
                        </form>
                    `;
                }
            }

            inspectBody.innerHTML = `
                <div class="mb-16" style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                    <div>
                        <h4 style="margin:0 0 4px;">${App.escapeHtml(task.title)}</h4>
                        <div class="text-muted">Assigned to: <strong>${App.escapeHtml(task.employee_name)}</strong> (${App.escapeHtml(task.employee_code)})</div>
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
                    <div class="task-detail-block">${App.escapeHtml(task.instructions || 'No additional instructions provided.')}</div>
                </div>

                <div class="form-group">
                    <div class="form-label">Latest Employee Progress Note</div>
                    <div class="task-detail-block">${App.escapeHtml(task.progress_note || 'No progress note submitted yet.')}</div>
                </div>

                ${reviewHtml}

                <div class="mt-20">
                    <div class="form-label">Status Timeline</div>
                    <ul class="timeline-list">${logsHtml}</ul>
                </div>
            `;

            const reviewForm = document.getElementById('reviewCompletedTaskForm');
            if (reviewForm) {
                reviewForm.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    try {
                        const revRes = await App.api('api/admin/tasks.php', {
                            method: 'PUT',
                            body: {
                                action: 'review',
                                assignment_id: Number(assignmentId),
                                review_note: document.getElementById('adminReviewNote').value.trim(),
                            },
                        });
                        App.toast(revRes.message);
                        inspectModal.hidden = true;
                        loadMonitoring(currentPage);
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
        timer = setTimeout(() => loadMonitoring(1), 250);
    });
    statusFilter.addEventListener('change', () => loadMonitoring(1));
    presetFilter.addEventListener('change', () => loadMonitoring(1));

    loadMonitoring(1);
}

/* --------------------------------------------------------------------------
   9. Admin Profile
   -------------------------------------------------------------------------- */
function initAdminProfile() {
    const form = document.getElementById('adminProfileForm');
    const saveBtn = document.getElementById('saveAdminProfileBtn');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fullName = document.getElementById('adminFullName').value.trim();
        const email = document.getElementById('adminEmail').value.trim();
        const phone = document.getElementById('adminPhone').value.trim();
        const currentPassword = document.getElementById('adminCurrentPassword').value;
        const newPassword = document.getElementById('adminNewPassword').value;
        const confirmPassword = document.getElementById('adminConfirmPassword').value;

        if (!fullName || !email) {
            App.toast('Full name and email address are required.', 'error');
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
        saveBtn.textContent = 'Updating...';

        try {
            const res = await App.api('api/admin/profile.php', {
                method: 'PUT',
                body: {
                    full_name: fullName,
                    email,
                    phone,
                    current_password: currentPassword,
                    new_password: newPassword,
                    confirm_password: confirmPassword,
                },
            });
            App.toast(res.message);
            document.getElementById('adminSummaryName').textContent = fullName;
            document.getElementById('adminSummaryEmail').textContent = email;
            document.getElementById('adminSummaryPhone').textContent = phone || 'Not set';
            document.getElementById('adminCurrentPassword').value = '';
            document.getElementById('adminNewPassword').value = '';
            document.getElementById('adminConfirmPassword').value = '';
        } catch (err) {
            App.toast(err.message, 'error');
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Update Profile';
        }
    });
}


/* --------------------------------------------------------------------------
   10. Team Leader Management & Team Member Assignment
   -------------------------------------------------------------------------- */
function initTeamLeadersPage() {
    const searchInput = document.getElementById('tlSearchInput');
    const deptFilter = document.getElementById('tlDepartmentFilter');
    const resetBtn = document.getElementById('tlResetFilterBtn');
    const tbody = document.getElementById('teamLeadersTableBody');
    const paginationEl = document.getElementById('teamLeadersPagination');
    const totalLabel = document.getElementById('tlTotalLabel');

    const leaderModal = document.getElementById('leaderFormModal');
    const leaderForm = document.getElementById('leaderForm');
    const leaderModalTitle = document.getElementById('leaderModalTitle');
    const openAddBtn = document.getElementById('openAddLeaderModalBtn');
    const saveLeaderBtn = document.getElementById('saveLeaderBtn');
    const statusGroup = document.getElementById('tlStatusGroup');
    const passwordLabel = document.getElementById('tlPasswordLabel');

    const teamModal = document.getElementById('assignTeamModal');
    const teamForm = document.getElementById('assignTeamForm');
    const teamChecklist = document.getElementById('assignTeamChecklist');
    const teamSubtitle = document.getElementById('assignTeamSubtitle');
    const saveTeamBtn = document.getElementById('saveTeamMembersBtn');

    let currentPage = 1;
    let deptLoaded = false;

    document.querySelectorAll('[data-close-leader-modal]').forEach((btn) => {
        btn.addEventListener('click', () => { leaderModal.hidden = true; });
    });
    document.querySelectorAll('[data-close-team-modal]').forEach((btn) => {
        btn.addEventListener('click', () => { teamModal.hidden = true; });
    });

    openAddBtn.addEventListener('click', () => {
        document.getElementById('tlRecordId').value = '';
        leaderForm.reset();
        document.getElementById('tlJoiningDate').value = new Date().toISOString().slice(0, 10);
        leaderModalTitle.textContent = 'Add Team Leader';
        saveLeaderBtn.textContent = 'Create Team Leader';
        statusGroup.hidden = true;
        passwordLabel.innerHTML = 'Initial Password <span class="required">*</span>';
        leaderModal.hidden = false;
    });

    async function loadTeamLeaders(page = 1) {
        currentPage = page;
        const params = new URLSearchParams({
            page: String(page),
            limit: '10',
            search: searchInput.value.trim(),
            department: deptFilter.value,
        });

        try {
            const res = await App.api(`api/admin/team-leaders.php?${params.toString()}`);
            const { team_leaders, departments, pagination } = res.data;

            if (!deptLoaded) {
                deptFilter.innerHTML = '<option value="">All Departments</option>' +
                    departments.map((d) => `<option value="${App.escapeHtml(d)}">${App.escapeHtml(d)}</option>`).join('');
                deptLoaded = true;
            }

            totalLabel.textContent = `${pagination.total} team leader${pagination.total === 1 ? '' : 's'}`;

            if (!team_leaders.length) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">No Team Leaders found.</td></tr>';
            } else {
                tbody.innerHTML = team_leaders.map((l) => `
                    <tr>
                        <td><strong>${App.escapeHtml(l.leader_code)}</strong></td>
                        <td>${App.escapeHtml(l.full_name)}</td>
                        <td>
                            <div>${App.escapeHtml(l.email)}</div>
                            <div class="text-muted" style="font-size:12px;">${App.escapeHtml(l.phone)}</div>
                        </td>
                        <td>${App.escapeHtml(l.designation)}</td>
                        <td><span class="badge badge-neutral">${App.escapeHtml(l.department)}</span></td>
                        <td><span class="badge badge-info">${Number(l.team_size || 0)} member(s)</span></td>
                        <td>${accountStatusBadge(l.account_status || (Number(l.is_active) === 1 ? 'Active' : 'Blocked'))}</td>
                        <td class="text-right">
                            <div class="table-actions">
                                <button type="button" class="btn btn-sm btn-outline" data-manage-team="${l.id}">Manage Team</button>
                                <button type="button" class="btn btn-sm btn-secondary" data-edit-leader="${l.id}">Edit</button>
                                ${l.account_status === 'Active'
                                    ? `<button type="button" class="btn btn-sm btn-danger" data-toggle-tl-status="block" data-user-id="${l.user_id}" data-leader-name="${App.escapeHtml(l.full_name)}">Block</button>`
                                    : (l.account_status === 'Blocked'
                                        ? `<button type="button" class="btn btn-sm btn-success" data-toggle-tl-status="reactivate" data-user-id="${l.user_id}" data-leader-name="${App.escapeHtml(l.full_name)}">Reactivate</button>`
                                        : '')}
                            </div>
                        </td>
                    </tr>
                `).join('');

                tbody.querySelectorAll('[data-edit-leader]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        const id = btn.getAttribute('data-edit-leader');
                        try {
                            const detail = await App.api(`api/admin/team-leaders.php?id=${id}`);
                            const tl = detail.data.team_leader;
                            document.getElementById('tlRecordId').value = tl.id;
                            document.getElementById('tlCode').value = tl.leader_code;
                            document.getElementById('tlFullName').value = tl.full_name;
                            document.getElementById('tlEmail').value = tl.email;
                            document.getElementById('tlPhone').value = tl.phone;
                            document.getElementById('tlDesignation').value = tl.designation;
                            document.getElementById('tlDepartment').value = tl.department;
                            document.getElementById('tlJoiningDate').value = tl.joining_date;
                            document.getElementById('tlIsActive').value = String(tl.is_active);
                            document.getElementById('tlPassword').value = '';
                            leaderModalTitle.textContent = 'Edit Team Leader';
                            saveLeaderBtn.textContent = 'Save Changes';
                            statusGroup.hidden = false;
                            passwordLabel.textContent = 'Reset Password (Optional)';
                            leaderModal.hidden = false;
                        } catch (err) {
                            App.toast(err.message, 'error');
                        }
                    });
                });

                tbody.querySelectorAll('[data-manage-team]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        const id = btn.getAttribute('data-manage-team');
                        try {
                            const detail = await App.api(`api/admin/team-leaders.php?id=${id}`);
                            const { team_leader, employees } = detail.data;
                            document.getElementById('assignTeamLeaderId').value = team_leader.id;
                            teamSubtitle.textContent = `Assign employees to report to ${team_leader.full_name} (${team_leader.leader_code}):`;

                            if (!employees.length) {
                                teamChecklist.innerHTML = '<p class="text-muted">No employees available.</p>';
                            } else {
                                teamChecklist.innerHTML = employees.map((e) => {
                                    const checked = Number(e.team_leader_id) === Number(team_leader.user_id) ? 'checked' : '';
                                    const otherNote = e.team_leader_id && Number(e.team_leader_id) !== Number(team_leader.user_id)
                                        ? ' <span class="text-muted" style="font-size:11.5px;">(Currently assigned to another leader)</span>'
                                        : '';
                                    return `
                                        <label class="team-check-item">
                                            <input type="checkbox" name="team_emp_ids" value="${e.id}" ${checked}>
                                            <span>
                                                <strong>${App.escapeHtml(e.full_name)}</strong> (${App.escapeHtml(e.employee_code)})
                                                — ${App.escapeHtml(e.department)}${otherNote}
                                            </span>
                                        </label>
                                    `;
                                }).join('');
                            }
                            teamModal.hidden = false;
                        } catch (err) {
                            App.toast(err.message, 'error');
                        }
                    });
                });

                tbody.querySelectorAll('[data-toggle-tl-status]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        const action = btn.getAttribute('data-toggle-tl-status');
                        const userId = Number(btn.getAttribute('data-user-id'));
                        const name = btn.getAttribute('data-leader-name');
                        const isBlock = action === 'block';
                        const ok = await App.confirmDialog(
                            isBlock
                                ? `Block Team Leader "${name}"? Their account access will be disabled while preserving all team and task history.`
                                : `Reactivate Team Leader "${name}"?`,
                            isBlock ? 'Block Team Leader' : 'Reactivate Team Leader',
                            isBlock ? 'Block' : 'Reactivate'
                        );
                        if (!ok) return;

                        try {
                            const res = await App.api('api/admin/accounts.php', {
                                method: 'PUT',
                                body: { action, user_id: userId },
                            });
                            App.toast(res.message);
                            loadTeamLeaders(currentPage);
                        } catch (err) {
                            App.toast(err.message, 'error');
                        }
                    });
                });
            }

            App.renderPagination(paginationEl, pagination, loadTeamLeaders);
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    leaderForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const recordId = document.getElementById('tlRecordId').value;
        const isEdit = recordId !== '';
        const payload = {
            leader_code: document.getElementById('tlCode').value.trim(),
            full_name: document.getElementById('tlFullName').value.trim(),
            email: document.getElementById('tlEmail').value.trim(),
            phone: document.getElementById('tlPhone').value.trim(),
            designation: document.getElementById('tlDesignation').value.trim(),
            department: document.getElementById('tlDepartment').value.trim(),
            joining_date: document.getElementById('tlJoiningDate').value,
            password: document.getElementById('tlPassword').value,
        };
        if (isEdit) {
            payload.id = Number(recordId);
            payload.is_active = Number(document.getElementById('tlIsActive').value);
        } else if (!payload.password || payload.password.length < 6) {
            App.toast('Initial password must be at least 6 characters.', 'error');
            return;
        }

        saveLeaderBtn.disabled = true;
        try {
            const res = await App.api('api/admin/team-leaders.php', {
                method: isEdit ? 'PUT' : 'POST',
                body: payload,
            });
            App.toast(res.message);
            leaderModal.hidden = true;
            deptLoaded = false;
            loadTeamLeaders(currentPage);
        } catch (err) {
            App.toast(err.message, 'error');
        } finally {
            saveLeaderBtn.disabled = false;
        }
    });

    teamForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = Number(document.getElementById('assignTeamLeaderId').value);
        const checked = Array.from(teamChecklist.querySelectorAll('input[name="team_emp_ids"]:checked'))
            .map((cb) => Number(cb.value));

        saveTeamBtn.disabled = true;
        try {
            const res = await App.api('api/admin/team-leaders.php', {
                method: 'PUT',
                body: {
                    action: 'assign_members',
                    id,
                    employee_ids: checked,
                },
            });
            App.toast(res.message);
            teamModal.hidden = true;
            loadTeamLeaders(currentPage);
        } catch (err) {
            App.toast(err.message, 'error');
        } finally {
            saveTeamBtn.disabled = false;
        }
    });

    let timer;
    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => loadTeamLeaders(1), 250);
    });
    deptFilter.addEventListener('change', () => loadTeamLeaders(1));
    resetBtn.addEventListener('click', () => {
        searchInput.value = '';
        deptFilter.value = '';
        loadTeamLeaders(1);
    });

    loadTeamLeaders(1);
}


/* --------------------------------------------------------------------------
   11. Account Management & Registration Approvals (admin/accounts.php)
   -------------------------------------------------------------------------- */
function initAccountsPage() {
    const searchInput = document.getElementById('accSearchInput');
    const roleFilter = document.getElementById('accRoleFilter');
    const statusFilter = document.getElementById('accStatusFilter');
    const resetBtn = document.getElementById('accResetBtn');
    const tbody = document.getElementById('accountsTableBody');
    const paginationEl = document.getElementById('accountsPagination');
    const totalLabel = document.getElementById('accTotalLabel');

    let currentPage = 1;
    const modals = bindApprovalModals(() => loadAccounts(currentPage));

    async function loadAccounts(page = 1) {
        currentPage = page;
        const params = new URLSearchParams({
            page: String(page),
            limit: '10',
            search: searchInput.value.trim(),
            role: roleFilter.value,
            status: statusFilter.value,
        });

        try {
            const res = await App.api(`api/admin/accounts.php?${params.toString()}`);
            const { accounts, summary, pagination } = res.data;

            document.getElementById('accPendingCount').textContent = summary.pending;
            document.getElementById('accAwaitingApprovalMeta').textContent = `${summary.pending_approval} awaiting approval`;
            document.getElementById('accActiveCount').textContent = summary.active;
            document.getElementById('accBlockedCount').textContent = summary.blocked;
            document.getElementById('accRejectedCount').textContent = summary.rejected;
            totalLabel.textContent = `${pagination.total} account${pagination.total === 1 ? '' : 's'}`;

            if (!accounts.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No matching accounts found.</td></tr>';
            } else {
                tbody.innerHTML = accounts.map((a) => {
                    const roleBadge = a.role === 'team_leader'
                        ? '<span class="badge badge-warning">Team Leader</span>'
                        : '<span class="badge badge-info">Employee</span>';

                    let actionBtns = '';
                    if (a.account_status === 'Pending' && !a.approved_at) {
                        actionBtns = `
                            <button type="button" class="btn btn-sm btn-success" data-acc-approve="${a.user_id}">Approve</button>
                            <button type="button" class="btn btn-sm btn-danger" data-acc-reject="${a.user_id}">Reject</button>
                        `;
                    } else if (a.account_status === 'Pending' && a.approved_at) {
                        actionBtns = `
                            <button type="button" class="btn btn-sm btn-outline" data-acc-resend="${a.user_id}">Resend Setup Link</button>
                            <button type="button" class="btn btn-sm btn-danger" data-acc-block="${a.user_id}" data-acc-name="${App.escapeHtml(a.full_name)}">Block</button>
                        `;
                    } else if (a.account_status === 'Active') {
                        actionBtns = `
                            <button type="button" class="btn btn-sm btn-danger" data-acc-block="${a.user_id}" data-acc-name="${App.escapeHtml(a.full_name)}">Block</button>
                        `;
                    } else if (a.account_status === 'Blocked') {
                        actionBtns = `
                            <button type="button" class="btn btn-sm btn-success" data-acc-reactivate="${a.user_id}" data-acc-name="${App.escapeHtml(a.full_name)}">Reactivate</button>
                        `;
                    } else if (a.account_status === 'Rejected') {
                        actionBtns = `<span class="text-muted" style="font-size:12px;">${App.escapeHtml(a.rejection_reason || 'Rejected')}</span>`;
                    }

                    return `
                        <tr>
                            <td>
                                <strong>${App.escapeHtml(a.full_name)}</strong>
                                <div class="text-muted" style="font-size:12px;">${App.escapeHtml(a.email)} &bull; ${App.escapeHtml(a.phone || '--')}</div>
                            </td>
                            <td>
                                ${roleBadge}
                                <div class="text-muted" style="font-size:12px;margin-top:4px;">${App.escapeHtml(a.account_code || '--')}</div>
                            </td>
                            <td>
                                <div>${App.escapeHtml(a.designation || '--')}</div>
                                <div class="text-muted" style="font-size:12px;">${App.escapeHtml(a.department || 'General')}</div>
                            </td>
                            <td>${accountStatusBadge(a.account_status, a.approved_at)}</td>
                            <td>${App.formatDateTime(a.created_at)}</td>
                            <td class="text-right">
                                <div class="table-actions">${actionBtns}</div>
                            </td>
                        </tr>
                    `;
                }).join('');

                tbody.querySelectorAll('[data-acc-approve]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const uid = Number(btn.getAttribute('data-acc-approve'));
                        const target = accounts.find((x) => Number(x.user_id) === uid);
                        if (target) modals.openApprove(target);
                    });
                });

                tbody.querySelectorAll('[data-acc-reject]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const uid = Number(btn.getAttribute('data-acc-reject'));
                        const target = accounts.find((x) => Number(x.user_id) === uid);
                        if (target) modals.openReject(target);
                    });
                });

                tbody.querySelectorAll('[data-acc-resend]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        const uid = Number(btn.getAttribute('data-acc-resend'));
                        btn.disabled = true;
                        try {
                            const r = await App.api('api/admin/accounts.php', {
                                method: 'PUT',
                                body: { action: 'resend_setup', user_id: uid },
                            });
                            App.toast(r.message);
                            if (r.data && r.data.setup_link) {
                                modals.showSetupLink(r.data.setup_link);
                            }
                        } catch (err) {
                            App.toast(err.message, 'error');
                        } finally {
                            btn.disabled = false;
                        }
                    });
                });

                tbody.querySelectorAll('[data-acc-block]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        const uid = Number(btn.getAttribute('data-acc-block'));
                        const name = btn.getAttribute('data-acc-name');
                        const ok = await App.confirmDialog(
                            `Block "${name}"? They will immediately lose access to login, pages, and APIs, while all attendance and task history will be preserved.`,
                            'Block Account',
                            'Block Account'
                        );
                        if (!ok) return;
                        try {
                            const r = await App.api('api/admin/accounts.php', {
                                method: 'PUT',
                                body: { action: 'block', user_id: uid },
                            });
                            App.toast(r.message);
                            loadAccounts(currentPage);
                        } catch (err) {
                            App.toast(err.message, 'error');
                        }
                    });
                });

                tbody.querySelectorAll('[data-acc-reactivate]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        const uid = Number(btn.getAttribute('data-acc-reactivate'));
                        const name = btn.getAttribute('data-acc-name');
                        const ok = await App.confirmDialog(
                            `Reactivate "${name}" so they can sign in again?`,
                            'Reactivate Account',
                            'Reactivate'
                        );
                        if (!ok) return;
                        try {
                            const r = await App.api('api/admin/accounts.php', {
                                method: 'PUT',
                                body: { action: 'reactivate', user_id: uid },
                            });
                            App.toast(r.message);
                            loadAccounts(currentPage);
                        } catch (err) {
                            App.toast(err.message, 'error');
                        }
                    });
                });
            }

            App.renderPagination(paginationEl, pagination, loadAccounts);
        } catch (err) {
            App.toast(err.message, 'error');
        }
    }

    let timer;
    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => loadAccounts(1), 250);
    });
    roleFilter.addEventListener('change', () => loadAccounts(1));
    statusFilter.addEventListener('change', () => loadAccounts(1));
    resetBtn.addEventListener('click', () => {
        searchInput.value = '';
        roleFilter.value = '';
        statusFilter.value = '';
        loadAccounts(1);
    });

    loadAccounts(1);
}
