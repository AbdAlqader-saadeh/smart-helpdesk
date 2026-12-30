import { ApiError, apiRequest, fetchCurrentUser } from '../lib/api';
import { clear, el } from '../lib/dom';
import { t } from '../lib/i18n';
import { showToast } from '../lib/toast';

const HEARTBEAT_MS = 15000;

const fail = (error) => showToast(error instanceof ApiError ? error.message : t('action_failed'), 'error');

/** Merge notice for everyone; tags, canned responses, merging and the collision warning for staff. */
export async function initStaffTools() {
    const base = `/api/tickets/${document.body.dataset.ticketId}`;

    let user;
    let ticket;
    try {
        user = await fetchCurrentUser();
        if (!user) return;
        ticket = (await apiRequest(base)).data;
    } catch {
        return; // The main page script already reports load errors.
    }

    if (ticket.merged_into_id) showMergedNotice(ticket.merged_into_id);
    if (user.role !== 'agent' && user.role !== 'admin') return;

    initViewers(base);
    initTags(base);
    initCanned();
    if (!ticket.merged_into_id) initMerge(base);
}

function showMergedNotice(targetId) {
    const notice = document.getElementById('merged-notice');
    notice.append(`${t('merged_into')} `, el('a', { href: `/tickets/${targetId}`, className: 'link font-medium', text: `#${targetId}` }));
    notice.classList.remove('hidden');
    document.getElementById('reply-composer-section')?.classList.add('hidden');
}

function initViewers(base) {
    const warning = document.getElementById('viewers-warning');
    const beat = async () => {
        if (document.hidden) return;
        try {
            const { data } = await apiRequest(`${base}/viewing`, { method: 'POST' });
            warning.textContent = t('viewing_now', { names: data.join(', ') });
            warning.classList.toggle('hidden', data.length === 0);
        } catch {
            warning.classList.add('hidden'); // A missed beat is not worth a toast.
        }
    };
    beat();
    window.setInterval(beat, HEARTBEAT_MS);
    document.addEventListener('visibilitychange', beat);
}

function initTags(base) {
    const list = document.getElementById('tags-list');
    const form = document.getElementById('tag-form');
    const input = document.getElementById('tag-input');

    const render = (tags) => {
        clear(list);
        tags.forEach((tag) => list.appendChild(el('li', { className: 'badge badge-ghost gap-1' }, [
            el('span', { dir: 'auto', text: tag.name }),
            el('button', {
                type: 'button',
                'aria-label': t('tag_remove', { name: tag.name }),
                text: '✕',
                onClick: () => apiRequest(`${base}/tags/${tag.id}`, { method: 'DELETE' }).then(load).catch(fail),
            }),
        ])));
    };
    const suggest = async () => {
        const { data } = await apiRequest('/api/tags');
        const options = document.getElementById('tag-suggestions');
        clear(options);
        data.forEach((tag) => options.appendChild(el('option', { value: tag.name })));
    };
    const load = async () => render((await apiRequest(`${base}/tags`)).data);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            render((await apiRequest(`${base}/tags`, { method: 'POST', body: { name: input.value.trim() } })).data);
            form.reset();
            await suggest();
        } catch (error) {
            fail(error);
        }
    });

    document.getElementById('tags-section').classList.remove('hidden');
    Promise.all([load(), suggest()]).catch(fail);
}

function initCanned() {
    const select = document.getElementById('canned-select');
    const remove = document.getElementById('canned-delete-btn');
    const draft = document.getElementById('reply-draft-input');
    let responses = [];
    const selected = () => responses.find((item) => String(item.id) === select.value);

    const load = async () => {
        responses = (await apiRequest('/api/canned-responses')).data;
        const placeholder = select.options[0];
        select.replaceChildren(placeholder, ...responses.map((item) => el('option', { value: item.id, text: item.title })));
        select.value = '';
        remove.classList.add('hidden');
    };

    select.addEventListener('change', () => {
        const item = selected();
        remove.classList.toggle('hidden', !item);
        if (!item) return;
        // Added after any text already typed, never over it.
        draft.value = [draft.value.trim(), item.body].filter(Boolean).join('\n\n').slice(0, 4000);
        draft.focus();
    });

    document.getElementById('canned-save-btn').addEventListener('click', async () => {
        const body = draft.value.trim();
        if (!body) {
            showToast(t('draft_empty'), 'info');
            return;
        }
        const title = window.prompt(t('canned_title_prompt'))?.trim();
        if (!title) return;
        try {
            await apiRequest('/api/canned-responses', { method: 'POST', body: { title, body } });
            await load();
            showToast(t('canned_saved'), 'success');
        } catch (error) {
            fail(error);
        }
    });

    remove.addEventListener('click', () => {
        const item = selected();
        if (!item || !window.confirm(t('canned_delete_confirm', { title: item.title }))) return;
        apiRequest(`/api/canned-responses/${item.id}`, { method: 'DELETE' }).then(load).catch(fail);
    });

    document.getElementById('canned-row').classList.remove('hidden');
    load().catch(fail);
}

async function initMerge(base) {
    const select = document.getElementById('merge-target');
    const button = document.getElementById('merge-btn');

    let candidates;
    try {
        candidates = (await apiRequest(`${base}/merge-candidates`)).data;
    } catch (error) {
        fail(error);
        return;
    }
    if (candidates.length === 0) return;

    candidates.forEach((item) => select.appendChild(el('option', { value: item.id, text: `#${item.id} ${item.title}` })));
    document.getElementById('merge-section').classList.remove('hidden');

    button.addEventListener('click', async () => {
        const id = Number(select.value);
        if (!window.confirm(t('merge_confirm', { id }))) return;
        button.disabled = true;
        try {
            await apiRequest(`${base}/merge`, { method: 'POST', body: { target_id: id } });
            window.location.href = `/tickets/${id}`;
        } catch (error) {
            button.disabled = false;
            fail(error);
        }
    });
}
