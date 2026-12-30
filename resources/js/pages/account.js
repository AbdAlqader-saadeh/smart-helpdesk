import { ApiError, apiRequest } from '../lib/api';
import { t } from '../lib/i18n';

const endpoints = { forgot: '/api/forgot-password', reset: '/api/reset-password', invite: '/api/invitations/accept' };

/** Forgot password, reset password and accept invitation. */
export function initAccountPage() {
    const { mode, token } = document.body.dataset;
    const form = document.getElementById('account-form');
    const message = document.getElementById('account-message');
    if (!form || !endpoints[mode]) return;

    if (mode === 'reset') {
        form.elements.email.value = new URLSearchParams(window.location.search).get('email') || '';
    }

    const show = (text, isError) => {
        message.textContent = text;
        message.classList.remove('hidden');
        message.classList.toggle('text-error', isError);
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const body = Object.fromEntries(new FormData(form));
        if (mode !== 'forgot') body.token = token;

        try {
            const response = await apiRequest(endpoints[mode], { method: 'POST', body });
            show(mode === 'invite' ? t('invite_accepted') : response.message, false);
            form.classList.add('hidden');
        } catch (error) {
            const first = error instanceof ApiError && error.errors ? Object.values(error.errors)[0]?.[0] : null;
            show(first || error.message || t('action_failed'), true);
        }
    });
}
