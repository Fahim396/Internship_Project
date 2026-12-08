<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_role('admin');
render_app_header('Task Assignment', 'assign-task', $admin);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Assign New Task</h2>
        <p class="page-subheading">Define task scope, instructions, priority, deadline, and assign to an Employee or Team Leader.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('admin/tasks.php')) ?>" class="btn btn-secondary">Manage Tasks</a>
    </div>
</div>

<div class="card form-card-lg" id="assignTaskPageRoot">
    <div class="card-header">
        <h3 class="card-title">Task Assignment Details</h3>
    </div>
    <div class="card-body">
        <form id="assignTaskForm" novalidate>
            <div class="form-grid-2">
                <div class="form-group form-span-2">
                    <label for="taskTitle" class="form-label">Task Title <span class="required">*</span></label>
                    <input type="text" id="taskTitle" name="title" class="form-control"
                           placeholder="e.g., Prepare Q4 Client Onboarding Report" required>
                </div>

                <div class="form-group">
                    <label for="taskAssigneeType" class="form-label">Assign To Role <span class="required">*</span></label>
                    <select id="taskAssigneeType" name="assignee_type" class="form-control" required>
                        <option value="employee">Employee</option>
                        <option value="team_leader">Team Leader / Supervisor</option>
                    </select>
                </div>

                <div class="form-group" id="taskEmployeeGroup">
                    <label for="taskEmployeeId" class="form-label">Select Employee <span class="required">*</span></label>
                    <select id="taskEmployeeId" name="employee_id" class="form-control">
                        <option value="">Loading employees...</option>
                    </select>
                </div>

                <div class="form-group" id="taskTeamLeaderGroup" hidden>
                    <label for="taskTeamLeaderId" class="form-label">Select Team Leader <span class="required">*</span></label>
                    <select id="taskTeamLeaderId" name="team_leader_id" class="form-control">
                        <option value="">Loading team leaders...</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="taskPriority" class="form-label">Priority <span class="required">*</span></label>
                    <select id="taskPriority" name="priority" class="form-control" required>
                        <option value="Medium">Medium</option>
                        <option value="High">High</option>
                        <option value="Low">Low</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="taskDeadline" class="form-label">Deadline <span class="required">*</span></label>
                    <input type="date" id="taskDeadline" name="deadline" class="form-control"
                           value="<?= e(date('Y-m-d', strtotime('+3 days'))) ?>" required>
                </div>

                <div class="form-group form-span-2">
                    <label for="taskDescription" class="form-label">Task Description <span class="required">*</span></label>
                    <textarea id="taskDescription" name="description" class="form-control" rows="4"
                              placeholder="Describe the task objective and expected deliverables..." required></textarea>
                </div>

                <div class="form-group form-span-2">
                    <label for="taskInstructions" class="form-label">Step-by-Step Instructions</label>
                    <textarea id="taskInstructions" name="instructions" class="form-control" rows="4"
                              placeholder="Provide clear guidelines, references, or checklist items for the employee..."></textarea>
                </div>
            </div>

            <div class="form-actions">
                <a href="<?= e(url('admin/tasks.php')) ?>" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary" id="assignTaskBtn">Assign Task</button>
            </div>
        </form>
    </div>
</div>

<?php render_app_footer(['assets/js/admin.js']); ?>
