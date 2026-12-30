import { ApiError, apiRequest, fetchCurrentUser, getToken } from '../lib/api';
import { auditItem } from '../lib/audit';
import { clear, el, formatFullDate } from '../lib/dom';
import { t } from '../lib/i18n';
import { showToast } from '../lib/toast';

const fail = (error) => showToast(error instanceof ApiError ? error.message : t('action_failed'), 'error');

/** Assignment, SLA, attachments and history cards on the ticket page. */
export async function initTicketExtras() {
    const ticketId = document.body.dataset.ticketId;
    const base = `/api/tickets/${ticketId}`;

    let user;
    let ticket;
    try {
        user = await fetchCurrentUser();
        if (!user) return;
        ticket = (await apiRequest(base)).data;
    } catch {
        return; // The main page script already reports load errors.
    }

    const isStaff = user.role === 'agent' || user.role === 'admin';

    initAttachments(base, user, isStaff);
    initCsat(base, ticket, user);

    if (!isStaff) return;

    document.getElementById('internal-note-row')?.classList.remove('hidden');
    const loadHistory = initHistory(base);
    await initAssignment(base, ticket, loadHistory).catch(fail);
    // The properties form saves on its own; refresh when it does.
    document.getElementById('update-ticket-form')?.addEventListener('submit', () => {
        window.setTimeout(loadHistory, 1500);
    });
}

function initCsat(base, ticket, user) {
    const section = document.getElementById('csat-section');
    const result = document.getElementById('csat-result');
    const form = document.getElementById('csat-form');

    const showResult = (csat) => {
        result.textContent = `${'★'.repeat(csat.rating)} (${csat.rating}/5)${csat.comment ? ` · ${csat.comment}` : ''}`;
        result.classList.remove('hidden');
        form.classList.add('hidden');
        section.classList.remove('hidden');
    };

    if (ticket.csat) {
        showResult(ticket.csat);
        return;
    }

    const finished = ticket.status === 'resolved' || ticket.status === 'closed';
    if (!finished || user.role !== 'customer' || ticket.user_id !== user.id) return;

    form.classList.remove('hidden');
    section.classList.remove('hidden');
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            const response = await apiRequest(`${base}/rating`, {
                method: 'POST',
                body: {
                    rating: Number(document.getElementById('csat-rating').value),
                    comment: document.getElementById('csat-comment').value.trim() || null,
                },
            });
            showResult(response.data.csat);
            showToast(t('csat_thanks'), 'success');
        } catch (error) {
            fail(error);
        }
    });
}

function initHistory(base) {
    const list = document.getElementById('history-list');
    document.getElementById('history-section')?.classList.remove('hidden');

    const load = async () => {
        try {
            const { data } = await apiRequest(`${base}/history`);
            clear(list);
            data.forEach((entry) => list.appendChild(auditItem(entry)));
            if (data.length === 0) list.appendChild(el('li', { className: 'text-base-content/55', text: t('audit_empty') }));
        } catch (error) {
            fail(error);
        }
    };
    load();

    return load;
}

async function initAssignment(base, ticket, onChange) {
    const [staff, teams] = await Promise.all([apiRequest('/api/staff'), apiRequest('/api/teams')]);

    const fill = (select, items, current, emptyLabel, key) => {
        clear(select);
        select.appendChild(el('option', { value: '', text: emptyLabel }));
        items.forEach((item) => select.appendChild(el('option', { value: item.id, text: item.name })));
        select.value = current ?? '';
        select.addEventListener('change', async () => {
            try {
                await apiRequest(base, { method: 'PATCH', body: { [key]: select.value ? Number(select.value) : null } });
                showToast(t('assignment_saved'), 'success');
                onChange();
            } catch (error) {
                fail(error);
            }
        });
    };

    fill(document.getElementById('assignee-select'), staff.data, ticket.assignee_id, t('unassigned'), 'assignee_id');
    fill(document.getElementById('team-select'), teams.data, ticket.team_id, t('no_team'), 'team_id');

    const sla = ticket.sla || {};
    const list = document.getElementById('sla-list');
    const row = (label, due, doneAt, breached) => {
        if (!due) return;
        const overdue = breached || (!doneAt && new Date(due) < new Date());
        const text = doneAt ? `${t('sla_done')} ${formatFullDate(doneAt)}` : `${t('sla_due')} ${formatFullDate(due)}`;
        list.appendChild(el('div', { className: 'flex flex-wrap justify-between gap-1' }, [
            el('dt', { className: 'text-base-content/60', text: label }),
            el('dd', { className: overdue ? 'text-error font-medium' : '', text: overdue ? `${text} · ${t('sla_breached')}` : text }),
        ]));
    };
    clear(list);
    row(t('sla_response'), sla.first_response_due_at, sla.first_responded_at, sla.response_breached);
    row(t('sla_resolution'), sla.resolution_due_at, sla.resolved_at, sla.resolution_breached);

    document.getElementById('assignment-section')?.classList.remove('hidden');
}

function initAttachments(base, user, isStaff) {
    const section = document.getElementById('attachments-section');
    const list = document.getElementById('attachments-list');
    const form = document.getElementById('attachment-form');
    const input = document.getElementById('attachment-input');
    const internal = document.getElementById('attachment-internal');
    if (!section || !form) return;

    section.classList.remove('hidden');
    if (isStaff) document.getElementById('attachment-internal-row')?.classList.remove('hidden');

    // The download needs the Bearer token, so a plain link cannot be used.
    const download = async (file) => {
        const response = await fetch(`${base}/attachments/${file.id}`, {
            headers: { Authorization: `Bearer ${getToken()}` },
        });
        if (!response.ok) throw new ApiError(response.status, t('action_failed'));
        const url = URL.createObjectURL(await response.blob());
        el('a', { href: url, download: file.original_name }).click();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    };

    const load = async () => {
        const { data } = await apiRequest(`${base}/attachments`);
        clear(list);
        data.forEach((file) => {
            list.appendChild(el('li', { className: 'flex items-center justify-between gap-2' }, [
                el('button', {
                    type: 'button',
                    dir: 'auto',
                    className: 'link link-primary truncate text-start',
                    text: file.original_name,
                    onClick: () => download(file).catch(fail),
                }),
                el('span', { className: 'shrink-0 text-base-content/45', text: file.is_internal ? t('internal_note') : `${Math.ceil(file.size / 1024)} KB` }),
                user.role === 'admin'
                    ? el('button', {
                          type: 'button',
                          className: 'btn btn-ghost btn-xs text-error',
                          'aria-label': t('delete_file'),
                          text: '✕',
                          onClick: () => {
                              if (!window.confirm(t('delete_file_confirm'))) return;
                              apiRequest(`${base}/attachments/${file.id}`, { method: 'DELETE' }).then(load).catch(fail);
                          },
                      })
                    : null,
            ]));
        });
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!input.files.length) return;
        const body = new FormData();
        body.append('file', input.files[0]);
        if (isStaff && internal.checked) body.append('is_internal', '1');
        try {
            await apiRequest(`${base}/attachments`, { method: 'POST', body });
            form.reset();
            await load();
        } catch (error) {
            fail(error);
        }
    });

    load().catch(fail);
}
