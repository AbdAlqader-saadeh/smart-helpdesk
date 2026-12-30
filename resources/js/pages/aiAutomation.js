import { ApiError, apiRequest, fetchCurrentUser } from '../lib/api';
import { t } from '../lib/i18n';
import { showToast } from '../lib/toast';

const fail = (error) => showToast(error instanceof ApiError ? error.message : t('action_failed'), 'error');

/** The two admin switches on the settings page. */
export async function initAiAutomationSettings() {
    const user = await fetchCurrentUser().catch(() => null);
    if (user?.role !== 'admin') return;

    try {
        const { data } = await apiRequest('/api/ai-automation');
        document.querySelectorAll('[data-ai-setting]').forEach((box) => {
            box.checked = data[box.dataset.aiSetting];
            box.disabled = false;
            box.addEventListener('change', () => {
                apiRequest('/api/ai-automation', { method: 'PUT', body: { [box.dataset.aiSetting]: box.checked } })
                    .then(() => showToast(t('ai_setting_saved'), 'success'))
                    .catch((error) => {
                        box.checked = !box.checked;
                        fail(error);
                    });
            });
        });
    } catch (error) {
        fail(error);
    }
}

/** The automatic-answer and quality cards on the ticket page. */
export async function initTicketAutomation() {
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

    if (ticket.auto_reply) initAutoReply(base, ticket, user);

    if (user.role === 'customer') return;
    try {
        const { data } = await apiRequest(`${base}/quality-score`);
        if (!data) return;
        document.querySelectorAll('[data-quality]').forEach((node) => {
            node.textContent = `${data[node.dataset.quality]}/5`;
        });
        document.getElementById('quality-note').textContent = data.note;
        document.getElementById('quality-section').classList.remove('hidden');
    } catch {
        // No analytics permission: the card stays hidden.
    }
}

function initAutoReply(base, ticket, user) {
    const section = document.getElementById('auto-reply-section');
    const state = document.getElementById('auto-reply-state');
    const actions = document.getElementById('auto-reply-actions');
    if (!section) return;

    const { outcome } = ticket.auto_reply;
    const finished = ticket.status === 'resolved' || ticket.status === 'closed';
    const canAnswer = user.role === 'customer' && !outcome && !finished;

    state.textContent = canAnswer ? '' : t(`auto_reply_${outcome || 'sent'}`);
    state.classList.toggle('text-warning', outcome === 'human');
    actions.classList.toggle('hidden', !canAnswer);
    section.classList.remove('hidden');

    actions.querySelectorAll('[data-solved]').forEach((button) => {
        button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                await apiRequest(`${base}/auto-reply`, { method: 'POST', body: { solved: button.dataset.solved === '1' } });
                window.location.reload(); // Status and rating cards change too.
            } catch (error) {
                button.disabled = false;
                fail(error);
            }
        });
    });
}
