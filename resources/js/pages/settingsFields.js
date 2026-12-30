import { ApiError, apiRequest, fetchCurrentUser } from '../lib/api';
import { clear, el } from '../lib/dom';
import { t } from '../lib/i18n';
import { showToast } from '../lib/toast';

const fail = (error) => {
    const first = error instanceof ApiError ? Object.values(error.errors || {})[0]?.[0] : null;
    showToast(first || error.message || t('action_failed'), 'error');
};

/** Custom ticket fields and the SCIM token on the admin settings page. */
export async function initSettingsFields() {
    const user = await fetchCurrentUser().catch(() => null);
    if (user?.role !== 'admin') return;

    const form = document.getElementById('ticket-field-form');
    const list = document.getElementById('ticket-fields-list');

    const load = async () => {
        const { data } = await apiRequest('/api/ticket-fields');
        clear(list);
        data.forEach((field) => {
            const flags = [field.type, field.is_required && t('field_is_required'), field.is_staff_only && t('field_is_staff_only')].filter(Boolean);
            list.appendChild(el('li', { className: 'flex items-center justify-between gap-2' }, [
                el('span', { dir: 'auto', className: 'truncate', text: `${field.label} · ${flags.join(' · ')}` }),
                el('button', {
                    type: 'button',
                    className: 'btn btn-ghost btn-xs text-error',
                    'aria-label': t('custom_field_delete_confirm', { name: field.label }),
                    text: '✕',
                    onClick: () => {
                        if (!window.confirm(t('custom_field_delete_confirm', { name: field.label }))) return;
                        apiRequest(`/api/ticket-fields/${field.id}`, { method: 'DELETE' }).then(load).catch(fail);
                    },
                }),
            ]));
        });
        if (data.length === 0) list.appendChild(el('li', { className: 'text-base-content/55', text: t('custom_field_none') }));
    };

    form.elements.type.addEventListener('change', () => {
        form.elements.options.classList.toggle('hidden', form.elements.type.value !== 'select');
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const body = {
            label: form.elements.label.value.trim(),
            type: form.elements.type.value,
            is_required: form.elements.is_required.checked,
            is_staff_only: form.elements.is_staff_only.checked,
        };
        if (body.type === 'select') {
            body.options = form.elements.options.value.split(/[,،]/).map((option) => option.trim()).filter(Boolean);
        }
        try {
            await apiRequest('/api/ticket-fields', { method: 'POST', body });
            form.reset();
            form.elements.options.classList.add('hidden');
            await load();
        } catch (error) {
            fail(error);
        }
    });

    const scimForm = document.getElementById('scim-form');
    const status = document.getElementById('scim-status');
    const result = document.getElementById('scim-result');
    const revoke = document.getElementById('scim-revoke');

    const loadScim = async () => {
        const response = await apiRequest('/api/scim-token');
        status.textContent = t('scim_connected');
        status.classList.toggle('hidden', !response.connected);
        revoke.classList.toggle('hidden', !response.connected);
        if (!result.textContent) result.textContent = response.url;
    };

    scimForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            const response = await apiRequest('/api/scim-token', { method: 'POST', body: { password: scimForm.elements.password.value } });
            result.textContent = `${response.url}\n${response.token}`;
            scimForm.reset();
            await loadScim();
        } catch (error) {
            fail(error);
        }
    });

    revoke.addEventListener('click', () => {
        if (!window.confirm(t('scim_revoke_confirm'))) return;
        apiRequest('/api/scim-token', { method: 'DELETE' })
            .then(() => {
                result.textContent = '';
                return loadScim();
            })
            .catch(fail);
    });

    await Promise.all([load(), loadScim()]).catch(fail);
}
