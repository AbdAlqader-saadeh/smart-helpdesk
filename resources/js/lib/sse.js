import { ApiError, getToken } from './api';
import { getLocale, t } from './i18n';

/** POST and read server-sent events. EventSource cannot send the Bearer token. */
export async function postEventStream(path, body, onEvent) {
    const response = await fetch(path, {
        method: 'POST',
        headers: {
            Accept: 'text/event-stream, application/json',
            'Content-Type': 'application/json',
            'X-Locale': getLocale(),
            'Accept-Language': getLocale(),
            Authorization: `Bearer ${getToken()}`,
        },
        body: JSON.stringify(body),
    }).catch(() => {
        throw new ApiError(0, t('network_error'));
    });

    if (!response.ok) {
        const payload = await response.json().catch(() => null);
        throw new ApiError(response.status, payload?.message || t('err_generic'));
    }

    const reader = response.body.pipeThrough(new TextDecoderStream()).getReader();
    let buffer = '';
    for (;;) {
        const { value, done } = await reader.read();
        if (done) return;
        buffer += value;
        const blocks = buffer.split('\n\n');
        buffer = blocks.pop();
        for (const block of blocks) {
            const event = block.match(/^event: (.+)$/m)?.[1];
            const data = block.match(/^data: (.+)$/m)?.[1];
            if (event && data) onEvent(event, JSON.parse(data));
        }
    }
}
