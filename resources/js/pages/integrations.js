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

    return Promise.all([loadChannels(), loadWebhooks(), loadUsage()]).catch(fail);
}
