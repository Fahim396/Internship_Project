<?php
require_once __DIR__ . '/../includes/layout.php';
$leader = require_role('team_leader');
render_app_header('Team Task Monitoring', 'tasks', $leader);
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Team Task Monitoring</h2>
        <p class="page-subheading">Track team member task progress, update task statuses, and review completed work.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('team-leader/assign-task.php')) ?>" class="btn btn-primary">+ Assign Team Task</a>
    </div>
</div>

<div id="tlTasksPageRoot">
    <section class="stats-grid stats-grid-4 mb-20">
        <div class="stat-card"><div class="stat-info"><span class="stat-label">Total Tasks</span><span class="stat-value" id="tlMonTotal">--</span></div></div>
        <div class="stat-card"><div class="stat-info"><span class="stat-label">Pending</span><span class="stat-value text-warning" id="tlMonPending">--</span></div></div>
        <div class="stat-card"><div class="stat-info"><span class="stat-label">In Progress</span><span class="stat-value text-primary" id="tlMonProgress">--</span></div></div>
        <div class="stat-card"><div class="stat-info"><span class="stat-label">Completed</span><span class="stat-value text-success" id="tlMonCompleted">--</span></div></div>
    </section>

    <div class="card">
        <div class="card-header toolbar-wrap">
            <div class="filter-bar">
                <input type="text" id="tlTaskSearchInput" class="form-control" placeholder="Search task or member...">
                <select id="tlTaskScopeFilter" class="form-control">
                    <option value="all">All Team &amp; My Tasks</option>
                    <option value="team">Team Members' Tasks</option>
                    <option value="mine">Assigned to Me (by Admin)</option>
                </select>
                <select id="tlTaskStatusFilter" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Completed">Completed</option>
                </select>
                <select id="tlTaskPriorityFilter" class="form-control">
                    <option value="">All Priorities</option>
                    <option value="High">High</option>
                    <option value="Medium">Medium</option>
                    <option value="Low">Low</option>
                </select>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Task &amp; Priority</th>
                            <th>Assigned To</th>
                            <th>Assigned By</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th>Review</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="tlTasksTableBody">
                        <tr><td colspan="7" class="text-center text-muted">Loading team tasks...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer pagination-bar" id="tlTasksPagination"></div>
    </div>
</div>

<!-- Inspect, Update Progress & Review Modal -->
<div class="modal-backdrop" id="tlInspectModal" hidden>
    <div class="modal-dialog modal-lg" role="dialog" aria-modal="true" aria-labelledby="tlInspectTitle">
        <div class="modal-header">
            <h3 class="modal-title" id="tlInspectTitle">Task Progress &amp; Supervision</h3>
            <button type="button" class="modal-close" data-close-tl-inspect>&times;</button>
        </div>
        <div class="modal-body" id="tlInspectBody">Loading...</div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-close-tl-inspect>Close</button>
        </div>
    </div>
</div>

<?php render_app_footer(['assets/js/team-leader.js']); ?>
