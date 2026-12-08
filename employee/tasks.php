<?php
require_once __DIR__ . '/../includes/layout.php';
$user = require_role('employee');
render_app_header('My Tasks', 'tasks', $user);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">My Assigned Tasks</h2>
        <p class="page-subheading">Review instructions, track deadlines, and update task progress.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('employee/update-task-status.php')) ?>" class="btn btn-primary">Update Task Status</a>
    </div>
</div>

<div class="card" id="employeeTasksRoot">
    <div class="card-header toolbar-wrap">
        <div class="filter-bar">
            <input type="text" id="empTaskSearchInput" class="form-control" placeholder="Search tasks...">
            <select id="empTaskStatusFilter" class="form-control">
                <option value="">All Statuses</option>
                <option value="Pending">Pending</option>
                <option value="In Progress">In Progress</option>
                <option value="Completed">Completed</option>
            </select>
            <select id="empTaskPriorityFilter" class="form-control">
                <option value="">All Priorities</option>
                <option value="High">High</option>
                <option value="Medium">Medium</option>
                <option value="Low">Low</option>
            </select>
            <button type="button" class="btn btn-secondary" id="empTaskResetBtn">Reset</button>
        </div>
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
                        <th>Assigned By</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="empTasksTableBody">
                    <tr><td colspan="6" class="text-center text-muted">Loading your tasks...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-footer pagination-bar" id="empTasksPagination"></div>
</div>

<?php render_app_footer(['assets/js/employee.js']); ?>
