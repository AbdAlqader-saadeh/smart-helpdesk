import { ApiError, apiRequest, fetchCurrentUser } from '../lib/api';
import { auditItem } from '../lib/audit';
import { clear, el } from '../lib/dom';
import { t, translateRole } from '../lib/i18n';
import { renderSidebarUser } from '../lib/sidebar';
import { showToast } from '../lib/toast';

const fail = (error) => showToast(error instanceof ApiError ? error.message : t('action_failed'), 'error');

export async function initSettingsPage() {
    const user = await fetchCurrentUser().catch(() => null);
    renderSidebarUser(user);

    if (user?.role !== 'admin') {
        document.getElementById('settings-gate')?.classList.remove('hidden');
        return;
    }
    document.getElementById('settings-content')?.classList.remove('hidden');

    const list = document.getElementById('teams-list');
    let staff = [];

    const teamItem = (team) => {
        const memberIds = new Set(team.members.map((m) => m.id));
        const select = el('select', { className: 'select select-bordered select-xs', 'aria-label': t('add_member') }, [
            el('option', { value: '', text: t('add_member') }),
            ...staff.filter((s) => !memberIds.has(s.id)).map((s) => el('option', { value: s.id, text: `${s.name} (${translateRole(s.role)})` })),
        ]);
        select.addEventListener('change', () => {
            if (!select.value) return;
            apiRequest(`/api/teams/${team.id}/members`, { method: 'POST', body: { user_id: Number(select.value) } })
                .then(load)
                .catch(fail);
        });

        return el('li', { className: 'border saas-border rounded-lg p-3 space-y-2' }, [
            el('div', { className: 'flex items-center justify-between gap-2' }, [
                el('p', { dir: 'auto', className: 'text-sm font-medium', text: team.name }),
                el('button', {
                    type: 'button',
                    className: 'btn btn-ghost btn-xs text-error',
                    text: t('delete_team'),
                    onClick: () => {
                        if (!window.confirm(t('delete_team_confirm', { name: team.name }))) return;
                        apiRequest(`/api/teams/${team.id}`, { method: 'DELETE' }).then(load).catch(fail);
                    },
                }),
            ]),
            el('div', { className: 'flex flex-wrap items-center gap-1.5' }, [
                ...team.members.map((member) =>
                    el('button', {
                        type: 'button',
                        className: 'badge badge-outline gap-1 cursor-pointer',
                        'aria-label': `${t('remove_member')} ${member.name}`,
                        text: `${member.name} ✕`,
                        onClick: () => {
                            apiRequest(`/api/teams/${team.id}/members/${member.id}`, { method: 'DELETE' }).then(load).catch(fail);
                        },
                    })
                ),
                select,
            ]),
        ]);
    };

    const load = async () => {
        const [staffRes, teamsRes] = await Promise.all([apiRequest('/api/staff'), apiRequest('/api/teams')]);
        staff = staffRes.data;
        clear(list);
        teamsRes.data.forEach((team) => list.appendChild(teamItem(team)));
        if (teamsRes.data.length === 0) list.appendChild(el('li', { className: 'text-xs text-base-content/55', text: t('no_teams') }));
    };

    document.getElementById('team-form')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const input = document.getElementById('team-name');
        try {
            await apiRequest('/api/teams', { method: 'POST', body: { name: input.value.trim() } });
            input.value = '';
            await load();
        } catch (error) {
            fail(error);
        }
    });

    const auditList = document.getElementById('audit-list');
    const more = document.getElementById('audit-more');
    let page = 0;
    const loadAudit = async () => {
        const response = await apiRequest(`/api/audit-logs?page=${++page}`);
        response.data.forEach((entry) => auditList.appendChild(auditItem(entry, { withSubject: true })));
        more.classList.toggle('hidden', page >= response.last_page);
        if (response.total === 0) auditList.appendChild(el('li', { className: 'text-base-content/55', text: t('audit_empty') }));
    };
    more?.addEventListener('click', () => loadAudit().catch(fail));

    await Promise.all([load(), loadAudit()]).catch(fail);
}
