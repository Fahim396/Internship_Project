<?php
require_once __DIR__ . '/../includes/layout.php';
$leader = require_role('team_leader');
$preselectEmployeeId = (int) ($_GET['employee_id'] ?? 0);
render_app_header('Assign Team Task', 'assign-task', $leader);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Assign Task to Team Member</h2>
        <p class="page-subheading">Assign tasks exclusively to employees supervised under your team.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('team-leader/tasks.php')) ?>" class="btn btn-secondary">Team Task Monitoring</a>
    </div>
</div>

<div class="card form-card-lg" id="tlAssignTaskRoot" data-preselect-employee="<?= e((string) $preselectEmployeeId) ?>">
    <div class="card-header">
        <h3 class="card-title">Task Assignment Details</h3>
    </div>
    <div class="card-body">
        <form id="tlAssignTaskForm" novalidate>
            <div class="form-grid-2">
                <div class="form-group form-span-2">
                    <label for="tlTaskTitle" class="form-label">Task Title <span class="required">*</span></label>
                    <input type="text" id="tlTaskTitle" class="form-control"
                           placeholder="e.g., Complete Sprint Module Code Review" required>
                </div>

                <div class="form-group">
                    <label for="tlTaskEmployeeId" class="form-label">Assign To Team Member <span class="required">*</span></label>
                    <select id="tlTaskEmployeeId" class="form-control" required>
                        <option value="">Loading your team members...</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tlTaskPriority" class="form-label">Priority <span class="required">*</span></label>
                    <select id="tlTaskPriority" class="form-control" required>
                        <option value="Medium">Medium</option>
                        <option value="High">High</option>
                        <option value="Low">Low</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tlTaskDeadline" class="form-label">Deadline <span class="required">*</span></label>
                    <input type="date" id="tlTaskDeadline" class="form-control"
                           value="<?= e(date('Y-m-d', strtotime('+3 days'))) ?>" required>
                </div>

                <div class="form-group form-span-2">
                    <label for="tlTaskDescription" class="form-label">Task Description <span class="required">*</span></label>
                    <textarea id="tlTaskDescription" class="form-control" rows="4"
                              placeholder="Describe deliverables and goals..." required></textarea>
                </div>

                <div class="form-group form-span-2">
                    <label for="tlTaskInstructions" class="form-label">Instructions</label>
                    <textarea id="tlTaskInstructions" class="form-control" rows="4"
                              placeholder="Provide step-by-step instructions for your team member..."></textarea>
                </div>
            </div>

            <div class="form-actions">
                <a href="<?= e(url('team-leader/tasks.php')) ?>" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary" id="tlAssignTaskBtn">Assign Task</button>
            </div>
        </form>
    </div>
</div>

<?php render_app_footer(['assets/js/team-leader.js']); ?>
