/**
 * Shared Frontend Utilities: API client (with CSRF), Toast Alerts, Confirmation Modal,
 * Sidebar Drawer, Formatting, and Pagination Renderer.
 */

const App = (() => {
    const getMeta = (name) => {
        const el = document.querySelector(`meta[name="${name}"]`);
        return el ? el.getAttribute('content') || '' : '';
    };

    const baseUrl = getMeta('base-url').replace(/\/$/, '');
    const csrfToken = getMeta('csrf-token');

    function url(path) {
        const clean = String(path || '').replace(/^\/+/, '');
        return `${baseUrl}/${clean}`;
    }

    async function api(path, options = {}) {
        const method = (options.method || 'GET').toUpperCase();
        const headers = {
            'Accept': 'application/json',
            ...(options.headers || {}),
        };

        if (['POST', 'PUT', 'PATCH', 'DELETE'].includes(method)) {
            headers['X-CSRF-Token'] = csrfToken;
            if (options.body && !(options.body instanceof FormData)) {
                headers['Content-Type'] = 'application/json';
            }
        }

        const response = await fetch(url(path), {
            ...options,
            method,
            headers,
            credentials: 'same-origin',
            body: options.body && typeof options.body === 'object' && !(options.body instanceof FormData)
                ? JSON.stringify(options.body)
                : options.body,
        });

        let payload = {};
        try {
            payload = await response.json();
        } catch (err) {
            payload = { success: false, message: 'Unexpected server response.' };
        }

        if (response.status === 401 && !path.includes('api/auth/login.php')) {
            window.location.href = url('login.php');
            throw new Error(payload.message || 'Session expired.');
        }

        if (!response.ok || payload.success === false) {
            throw new Error(payload.message || 'Request failed.');
        }

        return payload;
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function toast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const el = document.createElement('div');
        el.className = `toast toast-${type === 'error' ? 'error' : 'success'}`;
        el.textContent = message;
        container.appendChild(el);

        setTimeout(() => {
            el.remove();
        }, 4000);
    }

    function confirmDialog(message, title = 'Confirm Action', confirmLabel = 'Confirm') {
        return new Promise((resolve) => {
            const modal = document.getElementById('confirmModal');
            const titleEl = document.getElementById('confirmModalTitle');
            const msgEl = document.getElementById('confirmModalMessage');
            const acceptBtn = document.getElementById('confirmModalAccept');
            const cancelBtns = modal ? modal.querySelectorAll('[data-confirm-cancel]') : [];

            if (!modal || !acceptBtn) {
                resolve(window.confirm(message));
                return;
            }

            titleEl.textContent = title;
            msgEl.textContent = message;
            acceptBtn.textContent = confirmLabel;
            modal.hidden = false;

            const cleanup = (result) => {
                modal.hidden = true;
                acceptBtn.removeEventListener('click', onAccept);
                cancelBtns.forEach((btn) => btn.removeEventListener('click', onCancel));
                resolve(result);
            };

            const onAccept = () => cleanup(true);
            const onCancel = () => cleanup(false);

            acceptBtn.addEventListener('click', onAccept);
            cancelBtns.forEach((btn) => btn.addEventListener('click', onCancel));
        });
    }

    function renderPagination(container, pagination, onPageChange) {
        if (!container || !pagination) return;
        const { page, total_pages, total } = pagination;
        const start = total === 0 ? 0 : (page - 1) * pagination.limit + 1;
        const end = Math.min(total, page * pagination.limit);

        container.innerHTML = `
            <span class="pagination-info">Showing ${start}-${end} of ${total} records</span>
            <div class="pagination-controls">
                <button type="button" class="btn btn-sm btn-outline" data-page="${page - 1}" ${page <= 1 ? 'disabled' : ''}>
                    Previous
                </button>
                <span class="btn btn-sm btn-secondary" style="cursor:default;">Page ${page} of ${total_pages}</span>
                <button type="button" class="btn btn-sm btn-outline" data-page="${page + 1}" ${page >= total_pages ? 'disabled' : ''}>
                    Next
                </button>
            </div>
        `;

        container.querySelectorAll('button[data-page]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = parseInt(btn.getAttribute('data-page'), 10);
                if (!Number.isNaN(target) && target >= 1 && target <= total_pages) {
                    onPageChange(target);
                }
            });
        });
    }

    function statusBadge(status) {
        const map = {
            'Present': 'badge-success',
            'Late': 'badge-warning',
            'Absent': 'badge-danger',
            'Pending': 'badge-warning',
            'In Progress': 'badge-primary',
            'Completed': 'badge-success',
            'High': 'badge-danger',
            'Medium': 'badge-warning',
            'Low': 'badge-info',
        };
        const cls = map[status] || 'badge-neutral';
        return `<span class="badge ${cls}">${escapeHtml(status)}</span>`;
    }

    function formatTime(dateTimeStr) {
        if (!dateTimeStr) return '--:--';
        const d = new Date(dateTimeStr.replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return escapeHtml(dateTimeStr);
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function formatDateTime(dateTimeStr) {
        if (!dateTimeStr) return '--';
        const d = new Date(dateTimeStr.replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return escapeHtml(dateTimeStr);
        return d.toLocaleString([], {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    }

    function initSidebar() {
        const sidebar = document.getElementById('appSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const openBtn = document.getElementById('sidebarToggleBtn');
        const closeBtn = document.getElementById('sidebarCloseBtn');

        if (!sidebar) return;

        const toggle = (open) => {
            sidebar.classList.toggle('open', open);
            if (overlay) overlay.classList.toggle('open', open);
        };

        if (openBtn) openBtn.addEventListener('click', () => toggle(true));
        if (closeBtn) closeBtn.addEventListener('click', () => toggle(false));
        if (overlay) overlay.addEventListener('click', () => toggle(false));
    }

    function initThemeToggle() {
        const btn = document.getElementById('themeToggleBtn');
        if (!btn) return;

        const sunSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>';
        const moonSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>';

        const renderIcon = () => {
            const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            btn.innerHTML = current === 'dark' ? sunSvg : moonSvg;
            btn.title = current === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode';
            btn.setAttribute('aria-pressed', current === 'dark' ? 'true' : 'false');
        };

        renderIcon();

        btn.addEventListener('click', () => {
            const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            renderIcon();
            window.dispatchEvent(new CustomEvent('wp:themechange', { detail: { theme: next } }));

            api('api/auth/theme.php', {
                method: 'POST',
                body: { theme: next },
            }).catch(() => {});
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initSidebar();
        initThemeToggle();
    });

    return {
        url,
        api,
        escapeHtml,
        toast,
        confirmDialog,
        renderPagination,
        statusBadge,
        formatTime,
        formatDateTime,
    };
})();
