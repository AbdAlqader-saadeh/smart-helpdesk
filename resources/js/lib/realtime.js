import { getToken } from './api';
import { el } from './dom';
import { t } from './i18n';

/**
 * Calls onActivity when the server says a ticket changed. Does nothing unless Reverb is
 * configured, and the websocket libraries are only downloaded when it is.
 */
export async function listenForActivity(channel, onActivity) {
    const meta = document.querySelector('meta[name="reverb"]');
    if (!meta || !getToken()) return;

    const config = JSON.parse(meta.content);
    const [{ default: Echo }, { default: Pusher }] = await Promise.all([import('laravel-echo'), import('pusher-js')]);

    window.Pusher = Pusher;
    const echo = new Echo({
        broadcaster: 'reverb',
        key: config.key,
        wsHost: config.host,
        wsPort: config.port,
        wssPort: config.port,
        forceTLS: config.scheme === 'https',
        enabledTransports: ['ws', 'wss'],
        authEndpoint: '/api/broadcasting/auth',
        auth: { headers: { Authorization: `Bearer ${getToken()}` } },
    });
    echo.private(channel).listen('.ticket.activity', onActivity);
}

/** A notice with a refresh button, so an unsent reply is never thrown away. */
export function showActivityNotice(onRefresh) {
    if (document.getElementById('activity-notice')) return;
    const notice = el('div', { id: 'activity-notice', role: 'status', className: 'fixed bottom-4 start-1/2 -translate-x-1/2 rtl:translate-x-1/2 z-50 saas-surface shadow-lg px-4 py-2 flex items-center gap-3 text-sm' }, [
        el('span', { text: t('activity_new') }),
        el('button', {
            type: 'button',
            className: 'btn btn-primary btn-xs',
            text: t('activity_refresh'),
            onClick: () => {
                notice.remove();
                onRefresh();
            },
        }),
    ]);
    document.body.appendChild(notice);
}
