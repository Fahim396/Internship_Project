<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_role('admin');
render_app_header('Task Progress Monitoring', 'task-monitoring', $admin);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Task Progress Monitoring</h2>
        <p class="page-subheading">Track real-time execution status, spot overdue deadlines, and review completed tasks.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('admin/assign-task.php')) ?>" class="btn btn-primary">+ Assign Task</a>
    </div>
</div>

<div id="taskMonitoringRoot">
    <section class="stats-grid stats-grid-4 mb-20">
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Pending</span>
                <span class="stat-value text-warning" id="monPendingCount">--</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">In Progress</span>
                <span class="stat-value text-primary" id="monProgressCount">--</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Completed</span>
                <span class="stat-value text-success" id="monCompletedCount">--</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Overdue / Awaiting Review</span>
                <span class="stat-value text-danger" id="monOverdueReviewCount">--</span>
            </div>
        </div>
    </section>

    <div class="card">
        <div class="card-header toolbar-wrap">
            <div class="filter-bar">
                <input type="text" id="monSearchInput" class="form-control" placeholder="Search task or employee...">
                <select id="monStatusFilter" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Completed">Completed</option>
                </select>
                <select id="monViewPreset" class="form-control">
                    <option value="">All Tasks</option>
                    <option value="awaiting_review">Completed (Awaiting Review)</option>
                    <option value="reviewed">Completed (Reviewed)</option>
                    <option value="overdue">Overdue Only</option>
                </select>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Task &amp; Priority</th>
                            <th>Employee</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th>Review</th>
                            <th class="text-right">Inspect</th>
                        </tr>
                    </thead>
                    <tbody id="monitoringTableBody">
                        <tr><td colspan="6" class="text-center text-muted">Loading progress data...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer pagination-bar" id="monitoringPagination"></div>
    </div>
</div>

<!-- Inspect & Review Task Modal -->
<div class="modal-backdrop" id="inspectTaskModal" hidden>
    <div class="modal-dialog modal-lg" role="dialog" aria-modal="true" aria-labelledby="inspectModalTitle">
        <div class="modal-header">
            <h3 class="modal-title" id="inspectModalTitle">Task Progress &amp; Review</h3>
            <button type="button" class="modal-close" data-close-inspect>&times;</button>
        </div>
        <div class="modal-body" id="inspectModalBody">
            Loading...
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-close-inspect>Close</button>
        </div>
    </div>
</div>

<?php render_app_footer(['assets/js/admin.js']); ?>
