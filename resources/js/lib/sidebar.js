import { apiRequest, clearAuth } from './api';
import { getInitials } from './dom';
import { t, translateRole } from './i18n';
import { showToast } from './toast';

export function initSidebar() {
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openBtn = document.getElementById('sidebar-open-btn');
    const closeBtn = document.getElementById('sidebar-close-btn');

    if (!sidebar) {
        return;
    }

    const isClosed = () =>
        sidebar.classList.contains('max-lg:ltr:-translate-x-full') ||
        sidebar.classList.contains('max-lg:rtl:translate-x-full');

    const setOpen = (isOpen) => {
        sidebar.classList.toggle('max-lg:ltr:-translate-x-full', !isOpen);
        sidebar.classList.toggle('max-lg:rtl:translate-x-full', !isOpen);
        sidebar.classList.toggle('translate-x-0', isOpen);
        if (backdrop) {
            backdrop.classList.toggle('hidden', !isOpen);
        }
        if (openBtn) {
            openBtn.setAttribute('aria-expanded', String(isOpen));
        }
        if (isOpen && closeBtn) {
            closeBtn.focus();
        }
    };

    openBtn?.addEventListener('click', () => setOpen(true));
    closeBtn?.addEventListener('click', () => setOpen(false));
    backdrop?.addEventListener('click', () => setOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !isClosed()) {
            setOpen(false);
        }
    });

    const logoutBtn = document.getElementById('sidebar-logout-btn');
    logoutBtn?.addEventListener('click', async () => {
        logoutBtn.disabled = true;
        try {
            await apiRequest('/api/logout', { method: 'POST' });
        } catch {
            // Clear local session even if token was already revoked.
        } finally {
            clearAuth();
            showToast(t('signed_out'), 'success');
            window.setTimeout(() => {
                window.location.href = '/login';
            }, 350);
        }
    });
}

const can = (user, permission) => user.role === 'admin' || (user.permissions || []).includes(permission);

export function renderSidebarUser(user) {
    const card = document.getElementById('sidebar-user-card');
    const signInLink = document.getElementById('sidebar-signin-link');
    const kbLink = document.getElementById('sidebar-kb-link');
    const nameEl = document.getElementById('sidebar-user-name');
    const roleEl = document.getElementById('sidebar-user-role');
    const initialsEl = document.getElementById('sidebar-user-initials');

    document.getElementById('sidebar-settings-link')?.classList.toggle('hidden', user?.role !== 'admin');
    document.getElementById('sidebar-security-link')?.classList.toggle('hidden', !user);
    const signupBtn = document.getElementById('sidebar-signup-link');
    const slug = user?.role === 'admin' ? user.organization?.slug : null;
    signupBtn?.classList.toggle('hidden', !slug);
    if (signupBtn) {
        signupBtn.onclick = async () => {
            const link = `${window.location.origin}/register/${slug}`;
            try {
                await navigator.clipboard.writeText(link);
                showToast(t('signup_link_copied'), 'success');
            } catch {
                window.prompt(t('copy_manual'), link);
            }
        };
    }

    if (!user) {
        card?.classList.add('hidden');
        signInLink?.classList.remove('hidden');
        kbLink?.classList.add('hidden');
        document.getElementById('sidebar-analytics-link')?.classList.add('hidden');
        return;
    }

    if (initialsEl) initialsEl.textContent = getInitials(user.name);
    if (nameEl) nameEl.textContent = user.name || user.email || t('unknown');
    if (roleEl) roleEl.textContent = translateRole(user.role);
    card?.classList.remove('hidden');
    signInLink?.classList.add('hidden');
    kbLink?.classList.toggle('hidden', !can(user, 'knowledge.manage'));
    document.getElementById('sidebar-analytics-link')?.classList.toggle('hidden', !can(user, 'analytics.view'));
}
