import { ApiError, apiRequest, fetchCurrentUser } from '../lib/api';
import { clear, el } from '../lib/dom';
import { t } from '../lib/i18n';
import { showToast } from '../lib/toast';

/** Custom fields on the create form and the ticket page, plus the AI article draft. */

const fail = (error) => {
    const first = error instanceof ApiError ? Object.values(error.errors || {})[0]?.[0] : null;
    showToast(first || error.message || t('action_failed'), 'error');
};

// One labelled input for a field definition, filled with its current value.
function control(field) {
    const attrs = { 'data-field-id': field.id, dir: 'auto' };
    const label = `${field.label}${field.is_required ? ' *' : ''}${field.is_staff_only ? ` (${t('field_is_staff_only')})` : ''}`;
    let input;

    if (field.type === 'checkbox') {
        input = el('input', { ...attrs, type: 'checkbox', className: 'checkbox checkbox-xs' });
        input.checked = field.value === '1';

        return el('div', {}, [
            el('label', { className: 'flex items-center gap-2 text-xs' }, [input, el('span', { dir: 'auto', text: label })]),
            el('p', { className: 'hidden text-xs text-error', 'data-create-error': `custom_fields.${field.id}` }),
        ]);
    }

    if (field.type === 'select') {
        input = el('select', { ...attrs, className: 'select select-bordered select-sm w-full bg-base-100' }, [
            el('option', { value: '', text: '—' }),
            ...(field.options || []).map((option) => el('option', { value: option, text: option })),
        ]);
    } else {
        input = el('input', {
            ...attrs,
            type: field.type === 'number' ? 'number' : 'text',
            step: field.type === 'number' ? 'any' : null,
            maxlength: field.type === 'text' ? 1000 : null,
            className: 'input input-bordered input-sm w-full bg-base-100',
        });
    }
    input.value = field.value ?? '';

    return el('div', { className: 'space-y-1' }, [
        el('label', { className: 'block space-y-1 text-xs font-medium' }, [el('span', { dir: 'auto', text: label }), input]),
        el('p', { className: 'hidden text-xs text-error', 'data-create-error': `custom_fields.${field.id}` }),
    ]);
}

function readValues(container) {
    const inputs = [...(container?.querySelectorAll('[data-field-id]') || [])];
    if (inputs.length === 0) return null;

    return Object.fromEntries(inputs.map((input) => [
        input.dataset.fieldId,
        input.type === 'checkbox' ? input.checked : input.value.trim() || null,
    ]));
}

export async function renderCreateFields() {
    const container = document.getElementById('custom-create-fields');
    if (!container) return;
    const { data } = await apiRequest('/api/ticket-fields');
    clear(container);
    data.forEach((field) => container.appendChild(control(field)));
}

export const readCreateFields = () => readValues(document.getElementById('custom-create-fields'));

export async function initTicketFields() {
    const base = `/api/tickets/${document.body.dataset.ticketId}`;
    const section = document.getElementById('custom-fields-section');
    const container = document.getElementById('custom-fields-inputs');
    const draftButton = document.getElementById('article-draft-btn');

    let user;
    let ticket;
    try {
        user = await fetchCurrentUser();
        if (!user) return;
        ticket = (await apiRequest(base)).data;
    } catch {
        return; // The main page script already reports load errors.
    }

    const render = (fields) => {
        clear(container);
        fields.forEach((field) => container.appendChild(control(field)));
        section.classList.toggle('hidden', fields.length === 0);
    };
    apiRequest(`${base}/fields`).then(({ data }) => render(data)).catch(fail);

    document.getElementById('custom-fields-form')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            const { data } = await apiRequest(`${base}/fields`, { method: 'PUT', body: { custom_fields: readValues(container) || {} } });
            render(data);
            showToast(t('custom_fields_saved'), 'success');
        } catch (error) {
            fail(error);
        }
    });

    const isStaff = user.role === 'agent' || user.role === 'admin';
    const canDraft = isStaff && (user.permissions || []).includes('knowledge.manage');
    if (!canDraft || !['resolved', 'closed'].includes(ticket.status)) return;

    draftButton.classList.remove('hidden');
    draftButton.addEventListener('click', async () => {
        const label = draftButton.textContent;
        draftButton.disabled = true;
        draftButton.textContent = t('article_drafting');
        try {
            await apiRequest(`${base}/article-draft`, { method: 'POST' });
            showToast(t('article_drafted'), 'success');
        } catch (error) {
            fail(error);
        } finally {
            draftButton.disabled = false;
            draftButton.textContent = label;
        }
    });
}
