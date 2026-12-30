import { ApiError, apiRequest } from '../lib/api';
import { clear, el } from '../lib/dom';
import { t } from '../lib/i18n';
import { showToast } from '../lib/toast';

const fail = (error) => {
    const first = error instanceof ApiError && error.errors ? Object.values(error.errors)[0]?.[0] : null;
    showToast(first || error.message || t('action_failed'), 'error');
};

/** Channels and webhooks on the admin settings page. */
export function initIntegrations() {
    const result = document.getElementById('channel-result');
    const forms = [...document.querySelectorAll('form[data-channel]')];

    const loadChannels = async () => {
        const { data } = await apiRequest('/api/channels');
        forms.forEach((form) => {
            const connected = data.includes(form.dataset.channel);
            form.querySelector('[data-channel-status]').classList.toggle('hidden', !connected);
            form.querySelector('[data-channel-disconnect]').classList.toggle('hidden', !connected);
        });
    };

    forms.forEach((form) => {
        const type = form.dataset.channel;
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                const response = await apiRequest(`/api/channels/${type}`, { method: 'PUT', body: Object.fromEntries(new FormData(form)) });
                const lines = [type === 'widget' ? `<script src="${response.url}" async></script>` : response.url];
                if (response.verify_token) lines.push(`Verify token: ${response.verify_token}`);
                if (response.telegram_registered === false) lines.push(t('telegram_needs_https'));
                // textContent: the snippet is shown to be copied, never run here.
                result.textContent = lines.join('\n');
                result.classList.remove('hidden');
                form.reset();
                await loadChannels();
            } catch (error) {
                fail(error);
            }
        });
        form.querySelector('[data-channel-disconnect]').addEventListener('click', () => {
            if (!window.confirm(t('disconnect_confirm'))) return;
            apiRequest(`/api/channels/${type}`, { method: 'DELETE' }).then(loadChannels).catch(fail);
        });
    });

    const list = document.getElementById('webhooks-list');
    const loadWebhooks = async () => {
        const { data } = await apiRequest('/api/webhooks');
        clear(list);
        data.forEach((hook) => {
            list.appendChild(el('li', { className: 'flex items-center justify-between gap-2' }, [
                el('span', { dir: 'ltr', className: 'truncate', text: `${hook.type} · ${hook.host} · ${hook.last_status ?? '—'}` }),
                el('button', {
                    type: 'button',
                    className: 'btn btn-ghost btn-xs text-error',
                    text: t('delete_file'),
                    onClick: () => apiRequest(`/api/webhooks/${hook.id}`, { method: 'DELETE' }).then(loadWebhooks).catch(fail),
                }),
            ]));
        });
    };

    document.getElementById('webhook-form')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const events = [...event.target.querySelectorAll('input[name="events"]:checked')].map((box) => box.value);
        const url = document.getElementById('webhook-url');
        try {
            const response = await apiRequest('/api/webhooks', {
                method: 'POST',
                body: { type: document.getElementById('webhook-type').value, url: url.value.trim(), events },
            });
            const secret = document.getElementById('webhook-secret');
            secret.textContent = `${t('webhook_secret_once')} ${response.secret}`;
            secret.classList.remove('hidden');
            url.value = '';
            await loadWebhooks();
        } catch (error) {
            fail(error);
        }
    });

    const loadUsage = async () => {
        const { data } = await apiRequest('/api/ai-usage');
        const body = document.getElementById('ai-usage-rows');
        clear(body);
        data.forEach((row) => {
            body.appendChild(el('tr', {}, [row.feature, row.calls, row.input_tokens, row.output_tokens, row.cost_usd ?? '—']
                .map((value) => el('td', { dir: 'ltr', text: String(value) }))));
        });
    };

    const loadRoles = async () => {
        const [{ data: roles }, members] = await Promise.all([apiRequest('/api/custom-roles'), apiRequest('/api/users')]);
        const list = document.getElementById('roles-list');
        clear(list);
        roles.forEach((role) => {
            list.appendChild(el('li', { className: 'flex items-center justify-between gap-2' }, [
                el('span', { dir: 'auto', text: `${role.name} · ${role.permissions.join(', ')}` }),
                el('button', {
                    type: 'button',
                    className: 'btn btn-ghost btn-xs text-error',
                    text: t('delete_file'),
                    onClick: () => apiRequest(`/api/custom-roles/${role.id}`, { method: 'DELETE' }).then(loadRoles).catch(fail),
                }),
            ]));
        });

        const agents = document.getElementById('role-agents');
        clear(agents);
        members.data.filter((member) => member.role === 'agent').forEach((member) => {
            const select = el('select', { className: 'select select-bordered select-xs bg-base-100', 'aria-label': member.name }, [
                el('option', { value: '', text: '—' }),
                ...roles.map((role) => el('option', { value: String(role.id), text: role.name })),
            ]);
            select.value = String(member.custom_role_id ?? '');
            select.addEventListener('change', () => {
                apiRequest(`/api/users/${member.id}/custom-role`, { method: 'PUT', body: { custom_role_id: select.value ? Number(select.value) : null } })
                    .then(() => showToast(t('role_saved'), 'success'))
                    .catch(fail);
            });
            agents.appendChild(el('li', { className: 'flex items-center justify-between gap-2' }, [el('span', { dir: 'auto', text: member.name }), select]));
        });
    };

    document.getElementById('role-form')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const permissions = [...event.target.querySelectorAll('input[name="permissions"]:checked')].map((box) => box.value);
        const name = document.getElementById('role-name');
        try {
            await apiRequest('/api/custom-roles', { method: 'POST', body: { name: name.value.trim(), permissions } });
            event.target.reset();
            await loadRoles();
        } catch (error) {
            fail(error);
        }
    });

    const ssoForm = document.getElementById('sso-settings-form');
    const showSso = (response) => {
        document.getElementById('sso-urls').textContent = `Redirect URI: ${response.redirect_uri}\nLogin: ${response.login_url}`;
        ssoForm.elements.issuer.value = response.data?.issuer ?? '';
        ssoForm.elements.client_id.value = response.data?.client_id ?? '';
        ssoForm.elements.client_secret.value = '';
    };
    const loadSso = async () => showSso(await apiRequest('/api/sso'));

    ssoForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            showSso(await apiRequest('/api/sso', { method: 'PUT', body: Object.fromEntries(new FormData(ssoForm)) }));
            showToast(t('sso_saved'), 'success');
        } catch (error) {
            fail(error);
        }
    });
    document.getElementById('sso-remove')?.addEventListener('click', () => {
        if (window.confirm(t('disconnect_confirm'))) {
            apiRequest('/api/sso', { method: 'DELETE' }).then(loadSso).catch(fail);
        }
    });

    return Promise.all([loadChannels(), loadWebhooks(), loadUsage(), loadRoles(), loadSso()]).catch(fail);
}
