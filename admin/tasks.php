<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_role('admin');
render_app_header('Task Management', 'tasks', $admin);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Task Management</h2>
        <p class="page-subheading">Browse, filter, edit, or delete assigned tasks across the organization.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('admin/assign-task.php')) ?>" class="btn btn-primary">+ Assign New Task</a>
    </div>
</div>

<div class="card" id="adminTasksPageRoot">
    <div class="card-header toolbar-wrap">
        <div class="filter-bar">
            <input type="text" id="taskSearchInput" class="form-control" placeholder="Search task title or employee...">
            <select id="taskEmployeeFilter" class="form-control">
                <option value="">All Employees</option>
            </select>
            <select id="taskPriorityFilter" class="form-control">
                <option value="">All Priorities</option>
                <option value="High">High</option>
                <option value="Medium">Medium</option>
                <option value="Low">Low</option>
            </select>
            <select id="taskStatusFilter" class="form-control">
                <option value="">All Statuses</option>
                <option value="Pending">Pending</option>
                <option value="In Progress">In Progress</option>
                <option value="Completed">Completed</option>
            </select>
            <button type="button" class="btn btn-secondary" id="taskResetFilterBtn">Reset</button>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Task Title</th>
                        <th>Assigned To</th>
                        <th>Priority</th>
                        <th>Deadline</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="adminTasksTableBody">
                    <tr><td colspan="6" class="text-center text-muted">Loading tasks...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-footer pagination-bar" id="adminTasksPagination"></div>
</div>

<!-- Edit Task Modal -->
<div class="modal-backdrop" id="editTaskModal" hidden>
    <div class="modal-dialog modal-lg" role="dialog" aria-modal="true" aria-labelledby="editTaskModalTitle">
        <div class="modal-header">
            <h3 class="modal-title" id="editTaskModalTitle">Edit Task</h3>
            <button type="button" class="modal-close" data-close-edit-task aria-label="Close">&times;</button>
        </div>
        <form id="editTaskForm" novalidate>
            <div class="modal-body">
                <input type="hidden" id="editTaskAssignmentId">
                <div class="form-grid-2">
                    <div class="form-group form-span-2">
                        <label for="editTaskTitle" class="form-label">Task Title <span class="required">*</span></label>
                        <input type="text" id="editTaskTitle" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="editTaskAssigneeType" class="form-label">Assignee Role</label>
                        <select id="editTaskAssigneeType" class="form-control">
                            <option value="employee">Employee</option>
                            <option value="team_leader">Team Leader</option>
                        </select>
                    </div>
                    <div class="form-group" id="editTaskEmpWrap">
                        <label for="editTaskEmployeeId" class="form-label">Assigned Employee <span class="required">*</span></label>
                        <select id="editTaskEmployeeId" class="form-control"></select>
                    </div>
                    <div class="form-group" id="editTaskTlWrap" hidden>
                        <label for="editTaskTeamLeaderId" class="form-label">Assigned Team Leader <span class="required">*</span></label>
                        <select id="editTaskTeamLeaderId" class="form-control"></select>
                    </div>
                    <div class="form-group">
                        <label for="editTaskPriority" class="form-label">Priority <span class="required">*</span></label>
                        <select id="editTaskPriority" class="form-control" required>
                            <option value="High">High</option>
                            <option value="Medium">Medium</option>
                            <option value="Low">Low</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="editTaskDeadline" class="form-label">Deadline <span class="required">*</span></label>
                        <input type="date" id="editTaskDeadline" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="editTaskStatus" class="form-label">Status</label>
                        <select id="editTaskStatus" class="form-control">
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Completed">Completed</option>
                        </select>
                    </div>
                    <div class="form-group form-span-2">
                        <label for="editTaskDescription" class="form-label">Description <span class="required">*</span></label>
                        <textarea id="editTaskDescription" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="form-group form-span-2">
                        <label for="editTaskInstructions" class="form-label">Instructions</label>
                        <textarea id="editTaskInstructions" class="form-control" rows="3"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-edit-task>Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveEditTaskBtn">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php render_app_footer(['assets/js/admin.js']); ?>
