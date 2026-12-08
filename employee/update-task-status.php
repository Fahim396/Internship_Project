<?php
require_once __DIR__ . '/../includes/layout.php';
$user = require_role('employee');
$assignmentId = (int) ($_GET['id'] ?? 0);
render_app_header('Update Task Status', 'update-status', $user);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Update Task Status</h2>
        <p class="page-subheading">Select an assigned task and update your current execution progress.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('employee/tasks.php')) ?>" class="btn btn-secondary">Back to My Tasks</a>
    </div>
</div>

<div class="card form-card-lg" id="updateTaskStatusRoot" data-assignment-id="<?= e((string) $assignmentId) ?>">
    <div class="card-header">
        <h3 class="card-title">Task Progress Update</h3>
    </div>
    <div class="card-body">
        <form id="updateTaskStatusForm" novalidate>
            <div class="form-group">
                <label for="statusTaskSelect" class="form-label">Select Task <span class="required">*</span></label>
                <select id="statusTaskSelect" class="form-control" required>
                    <option value="">Loading your tasks...</option>
                </select>
            </div>

            <div class="task-preview-box mb-16" id="selectedTaskPreview" hidden>
                <div class="preview-meta" id="previewTaskMeta"></div>
                <p class="preview-desc" id="previewTaskDesc"></p>
            </div>

            <div class="form-group">
                <label for="newTaskStatus" class="form-label">New Status <span class="required">*</span></label>
                <select id="newTaskStatus" class="form-control" required>
                    <option value="Pending">Pending</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Completed">Completed</option>
                </select>
            </div>

            <div class="form-group">
                <label for="taskProgressNote" class="form-label">Progress Note / Remarks</label>
                <textarea id="taskProgressNote" class="form-control" rows="4"
                          placeholder="Briefly describe what you completed or any blockers..."></textarea>
            </div>

            <div class="form-actions">
                <a href="<?= e(url('employee/tasks.php')) ?>" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary" id="submitTaskStatusBtn">Save Status Update</button>
            </div>
        </form>
    </div>
</div>

<?php render_app_footer(['assets/js/employee.js']); ?>
