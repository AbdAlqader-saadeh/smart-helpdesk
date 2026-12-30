import { ApiError, apiRequest, fetchCurrentUser } from '../lib/api';
import { clear, el } from '../lib/dom';
import { t } from '../lib/i18n';
import { renderSidebarUser } from '../lib/sidebar';
import { showToast } from '../lib/toast';

const fail = (error) => {
    const first = error instanceof ApiError && error.errors ? Object.values(error.errors)[0]?.[0] : null;
    showToast(first || error.message || t('action_failed'), 'error');
};

export async function initSecurityPage() {
    const user = await fetchCurrentUser().catch(() => null);
    if (!user) {
        window.location.href = '/login';
        return;
    }
    renderSidebarUser(user);

    const byId = (id) => document.getElementById(id);

    if (user.role !== 'customer') {
        byId('mcp-section').classList.remove('hidden');
    }
    byId('mcp-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            const response = await apiRequest('/api/mcp-tokens', { method: 'POST', body: { password: byId('mcp-password').value } });
            byId('mcp-password').value = '';
            byId('mcp-result').textContent = `claude mcp add --transport http relay ${response.url} --header "Authorization: Bearer ${response.token}"`;
            byId('mcp-result').classList.remove('hidden');
        } catch (error) {
            fail(error);
        }
    });
    byId('mcp-revoke').addEventListener('click', async () => {
        try {
            await apiRequest('/api/mcp-tokens', { method: 'DELETE' });
            byId('mcp-result').classList.add('hidden');
            showToast(t('mcp_revoked'), 'success');
        } catch (error) {
            fail(error);
        }
    });
    let enabled = Boolean(user.two_factor_confirmed_at);

    const render = () => {
        byId('two-factor-status').textContent = t(enabled ? 'two_factor_on' : 'two_factor_off');
        byId('two-factor-password-btn').textContent = t(enabled ? 'two_factor_disable' : 'two_factor_enable');
        byId('two-factor-password-form').classList.remove('hidden');
    };
    render();

    byId('two-factor-password-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const password = byId('two-factor-password').value;
        try {
            if (enabled) {
                await apiRequest('/api/two-factor', { method: 'DELETE', body: { password } });
                enabled = false;
                byId('two-factor-codes').classList.add('hidden');
                render();
            } else {
                const setup = await apiRequest('/api/two-factor', { method: 'POST', body: { password } });
                byId('two-factor-qr').src = setup.qr;
                byId('two-factor-secret').textContent = setup.secret;
                byId('two-factor-setup').classList.remove('hidden');
                byId('two-factor-password-form').classList.add('hidden');
            }
            byId('two-factor-password').value = '';
        } catch (error) {
            fail(error);
        }
    });

    byId('two-factor-confirm-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            const response = await apiRequest('/api/two-factor/confirm', {
                method: 'POST',
                body: { code: byId('two-factor-code').value.trim() },
            });
            const list = byId('two-factor-codes-list');
            clear(list);
            response.recovery_codes.forEach((code) => list.appendChild(el('li', { text: code })));
            byId('two-factor-setup').classList.add('hidden');
            byId('two-factor-codes').classList.remove('hidden');
            enabled = true;
            render();
        } catch (error) {
            fail(error);
        }
    });
}
