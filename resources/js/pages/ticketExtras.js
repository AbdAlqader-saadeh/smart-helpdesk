import { ApiError, apiRequest, fetchCurrentUser, getToken } from '../lib/api';
import { auditItem } from '../lib/audit';
import { clear, el, formatFullDate } from '../lib/dom';
import { t, translatePriority, translateStatus } from '../lib/i18n';
import { listenForActivity, showActivityNotice } from '../lib/realtime';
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

    listenForActivity(`tickets.${ticketId}`, () => showActivityNotice(() => window.location.reload()));

    initAttachments(base, user, isStaff);
    initCsat(base, ticket, user);

    if (!isStaff) return;

    document.getElementById('internal-note-row')?.classList.remove('hidden');
    const loadHistory = initHistory(base);
    initAgent(base);
    await initAssignment(base, ticket, loadHistory).catch(fail);
    // The properties form saves on its own; refresh when it does.
    document.getElementById('update-ticket-form')?.addEventListener('submit', () => {
        window.setTimeout(loadHistory, 1500);
    });
}

/** The AI agent card: run it, then approve or reject each proposal. */
function initAgent(base) {
    const section = document.getElementById('agent-section');
    const button = document.getElementById('agent-run-btn');
    const summary = document.getElementById('agent-summary');
    const list = document.getElementById('agent-actions');
    if (!section) return;
    section.classList.remove('hidden');

    const teamNames = apiRequest('/api/teams')
        .then(({ data }) => new Map(data.map((team) => [team.id, team.name])))
        .catch(() => new Map());

    const item = (action, teams) => {
        const { body, priority, status, team_id: teamId } = action.arguments;
        const pending = action.status === 'pending';
        const value = priority ? translatePriority(priority) : status ? translateStatus(status) : teams.get(teamId) || `#${teamId}`;
        const editor = body !== undefined
            ? el('textarea', { rows: 4, dir: 'auto', maxlength: 4000, 'aria-label': t(`agent_${action.type}`), className: 'textarea textarea-bordered w-full text-sm bg-base-100' })
            : null;
        if (editor) {
            editor.value = body;
            editor.readOnly = !pending;
        }

        const decide = (decision) => async (event) => {
            event.target.disabled = true;
            try {
                await apiRequest(`${base}/agent/actions/${action.id}/${decision}`, {
                    method: 'POST',
                    body: editor && decision === 'approve' ? { body: editor.value } : {},
                });
                // Approved changes show across the page, so reload it.
                if (decision === 'approve') window.location.reload();
                else await load();
            } catch (error) {
                event.target.disabled = false;
                fail(error);
            }
        };

        return el('li', { className: 'rounded-lg border saas-border bg-base-100/80 p-3 space-y-2' }, [
            el('p', { className: 'text-xs font-semibold', text: editor ? t(`agent_${action.type}`) : `${t(`agent_${action.type}`)}: ${value}` }),
            editor,
            pending
                ? el('div', { className: 'flex gap-2 justify-end' }, [
                      el('button', { type: 'button', className: 'btn btn-ghost btn-xs', text: t('agent_reject'), onClick: decide('reject') }),
                      el('button', { type: 'button', className: 'btn btn-primary btn-xs', text: t('agent_approve'), onClick: decide('approve') }),
                  ])
                : el('p', { className: 'text-[11px] text-base-content/55', text: t(`agent_status_${action.status}`) }),
        ]);
    };

    const render = async (run) => {
        const teams = await teamNames;
        clear(list);
        summary.classList.toggle('hidden', !run?.summary);
        summary.textContent = run?.summary || '';
        (run?.actions || []).forEach((action) => list.appendChild(item(action, teams)));
        if (run && run.actions.length === 0) list.appendChild(el('li', { className: 'text-xs text-base-content/55', text: t('agent_no_actions') }));
    };

    const load = async () => render((await apiRequest(`${base}/agent`)).data);

    button.addEventListener('click', async () => {
        button.disabled = true;
        const label = button.textContent;
        button.textContent = t('agent_running');
        try {
            await render((await apiRequest(`${base}/agent`, { method: 'POST' })).data);
        } catch (error) {
            fail(error);
        } finally {
            button.disabled = false;
            button.textContent = label;
        }
    });

    load().catch(fail);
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
