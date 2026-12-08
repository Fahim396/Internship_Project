<?php
require_once __DIR__ . '/../includes/layout.php';
$user = require_role('employee');
$assignmentId = (int) ($_GET['id'] ?? 0);
render_app_header('Task Details', 'tasks', $user);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Task Details</h2>
        <p class="page-subheading">Complete task description, instructions, deadline, and status log.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('employee/tasks.php')) ?>" class="btn btn-secondary">Back to My Tasks</a>
        <?php if ($assignmentId > 0): ?>
            <a href="<?= e(url('employee/update-task-status.php?id=' . $assignmentId)) ?>" class="btn btn-primary">Update Status</a>
        <?php endif; ?>
    </div>
</div>

<div id="taskDetailsRoot" data-assignment-id="<?= e((string) $assignmentId) ?>">
    <div class="card">
        <div class="card-body" id="taskDetailsBody">
            <p class="text-muted">Loading task details...</p>
        </div>
    </div>
</div>

<?php render_app_footer(['assets/js/employee.js']); ?>
