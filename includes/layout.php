<?php
/**
 * Shared Corporate Dashboard Layout (Sidebar, Topbar, Modals, Scripts)
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

/**
 * Return crisp inline SVG icons for sidebar & UI elements.
 */
function nav_icon(string $name): string
{
    $icons = [
        'dashboard' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>',
        'employees' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'add-employee' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>',
        'attendance' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="m9 16 2 2 4-4"/></svg>',
        'assign-task' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/><rect x="3" y="3" width="18" height="18" rx="3"/></svg>',
        'tasks' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
        'monitoring' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>',
        'update-status' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>',
        'profile' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        'logout' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
    ];

    return $icons[$name] ?? '';
}

/**
 * Render page header, sidebar, and open main content container.
 */
function render_app_header(string $pageTitle, string $activeMenu, array $user): void
{
    $csrfToken = get_csrf_token();
    $role = $user['role'];
    $initials = strtoupper(substr($user['full_name'], 0, 1));
    $roleLabel = 'Employee';
    if ($role === 'admin') {
        $roleLabel = 'Administrator';
    } elseif ($role === 'team_leader') {
        $roleLabel = $user['effective_designation'] ?: 'Team Leader';
    } elseif (!empty($user['designation'])) {
        $roleLabel = $user['designation'];
    }

    $adminMenu = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => url('admin/dashboard.php'), 'icon' => 'dashboard'],
        ['key' => 'accounts', 'label' => 'Account Management', 'href' => url('admin/accounts.php'), 'icon' => 'profile'],
        ['key' => 'team-leaders', 'label' => 'Team Leaders', 'href' => url('admin/team-leaders.php'), 'icon' => 'employees'],
        ['key' => 'employees', 'label' => 'Employee Management', 'href' => url('admin/employees.php'), 'icon' => 'employees'],
        ['key' => 'add-employee', 'label' => 'Add Employee', 'href' => url('admin/add-employee.php'), 'icon' => 'add-employee'],
        ['key' => 'attendance', 'label' => 'Attendance Management', 'href' => url('admin/attendance.php'), 'icon' => 'attendance'],
        ['key' => 'assign-task', 'label' => 'Task Assignment', 'href' => url('admin/assign-task.php'), 'icon' => 'assign-task'],
        ['key' => 'tasks', 'label' => 'Task Management', 'href' => url('admin/tasks.php'), 'icon' => 'tasks'],
        ['key' => 'task-monitoring', 'label' => 'Task Monitoring', 'href' => url('admin/task-monitoring.php'), 'icon' => 'monitoring'],
        ['key' => 'profile', 'label' => 'Admin Profile', 'href' => url('admin/profile.php'), 'icon' => 'profile'],
    ];

    $teamLeaderMenu = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => url('team-leader/dashboard.php'), 'icon' => 'dashboard'],
        ['key' => 'team-members', 'label' => 'My Team Members', 'href' => url('team-leader/team-members.php'), 'icon' => 'employees'],
        ['key' => 'attendance', 'label' => 'Team Attendance', 'href' => url('team-leader/attendance.php'), 'icon' => 'attendance'],
        ['key' => 'assign-task', 'label' => 'Assign Team Task', 'href' => url('team-leader/assign-task.php'), 'icon' => 'assign-task'],
        ['key' => 'tasks', 'label' => 'Team Task Monitoring', 'href' => url('team-leader/tasks.php'), 'icon' => 'monitoring'],
        ['key' => 'profile', 'label' => 'My Profile', 'href' => url('team-leader/profile.php'), 'icon' => 'profile'],
    ];

    $employeeMenu = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => url('employee/dashboard.php'), 'icon' => 'dashboard'],
        ['key' => 'attendance', 'label' => 'My Attendance', 'href' => url('employee/attendance.php'), 'icon' => 'attendance'],
        ['key' => 'tasks', 'label' => 'My Tasks', 'href' => url('employee/tasks.php'), 'icon' => 'tasks'],
        ['key' => 'update-status', 'label' => 'Update Task Status', 'href' => url('employee/update-task-status.php'), 'icon' => 'update-status'],
        ['key' => 'profile', 'label' => 'My Profile', 'href' => url('employee/profile.php'), 'icon' => 'profile'],
    ];

    if ($role === 'admin') {
        $menuItems = $adminMenu;
        $portalSubtitle = 'Admin Portal';
        $badgeClass = 'badge-primary';
        $badgeText = 'Admin';
    } elseif ($role === 'team_leader') {
        $menuItems = $teamLeaderMenu;
        $portalSubtitle = 'Team Leader Portal';
        $badgeClass = 'badge-warning';
        $badgeText = 'Team Leader';
    } else {
        $menuItems = $employeeMenu;
        $portalSubtitle = 'Employee Portal';
        $badgeClass = 'badge-info';
        $badgeText = 'Employee';
    }
    $theme = ($user['theme_preference'] ?? 'light') === 'dark' ? 'dark' : 'light';
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <title><?= e($pageTitle) ?> | <?= e(APP_SHORT_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/styles.css')) ?>">
</head>
<body class="app-body" data-role="<?= e($role) ?>">
<div class="app-shell">
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <aside class="sidebar" id="appSidebar" aria-label="Main Navigation">
        <div class="sidebar-brand">
            <div class="brand-logo" aria-hidden="true">WP</div>
            <div class="brand-text">
                <span class="brand-title"><?= e(APP_SHORT_NAME) ?></span>
                <span class="brand-subtitle"><?= e($portalSubtitle) ?></span>
            </div>
            <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Close Menu">&times;</button>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-label">Navigation</div>
            <?php foreach ($menuItems as $item): ?>
                <a href="<?= e($item['href']) ?>"
                   class="nav-link <?= $activeMenu === $item['key'] ? 'active' : '' ?>">
                    <span class="nav-icon"><?= nav_icon($item['icon']) ?></span>
                    <span class="nav-label"><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user-card">
                <div class="user-avatar"><?= e($initials) ?></div>
                <div class="user-meta">
                    <div class="user-name"><?= e($user['full_name']) ?></div>
                    <div class="user-role"><?= e($roleLabel) ?></div>
                </div>
            </div>
            <a href="<?= e(url('logout.php')) ?>" class="nav-link nav-logout" id="logoutBtn">
                <span class="nav-icon"><?= nav_icon('logout') ?></span>
                <span class="nav-label">Sign Out</span>
            </a>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle-btn" id="sidebarToggleBtn" aria-label="Toggle Menu">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <line x1="3" y1="12" x2="21" y2="12"/>
                        <line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
                <div>
                    <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
                    <p class="topbar-subtitle"><?= e(APP_NAME) ?></p>
                </div>
            </div>
            <div class="topbar-right">
                <button type="button" class="theme-toggle-btn" id="themeToggleBtn"
                        aria-label="Toggle Dark or Light Mode"
                        title="<?= $theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode' ?>">
                </button>
                <div class="topbar-date" title="Current Server Date">
                    <span class="dot-live"></span>
                    <span><?= e(date('D, M j, Y')) ?></span>
                </div>
                <div class="topbar-user-pill">
                    <span class="pill-avatar"><?= e($initials) ?></span>
                    <span class="pill-name"><?= e($user['full_name']) ?></span>
                    <span class="badge <?= e($badgeClass) ?>">
                        <?= e($badgeText) ?>
                    </span>
                </div>
            </div>
        </header>

        <main class="page-content">
    <?php
}

/**
 * Render closing layout tags, toast container, confirmation modal, and JS scripts.
 */
function render_app_footer(array $scripts = []): void
{
    ?>
        </main>
        <footer class="app-footer">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?></span>
            <span>Corporate Operations &amp; Task Monitoring</span>
        </footer>
    </div>
</div>

<!-- Toast Notification Container -->
<div class="toast-container" id="toastContainer" aria-live="polite"></div>

<!-- Reusable Confirmation Dialog -->
<div class="modal-backdrop" id="confirmModal" hidden>
    <div class="modal-dialog modal-sm" role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle">
        <div class="modal-header">
            <h3 class="modal-title" id="confirmModalTitle">Confirm Action</h3>
            <button type="button" class="modal-close" data-confirm-cancel aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <p id="confirmModalMessage">Are you sure you want to proceed?</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-confirm-cancel>Cancel</button>
            <button type="button" class="btn btn-danger" id="confirmModalAccept">Confirm</button>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php foreach ($scripts as $script): ?>
<script src="<?= e(url($script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
    <?php
}
