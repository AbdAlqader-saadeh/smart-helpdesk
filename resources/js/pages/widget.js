import { ApiError, apiRequest } from '../lib/api';
import { t } from '../lib/i18n';

export function initWidgetPage() {
    const base = `/api/widget/${document.body.dataset.widgetKey}`;
    const show = (node, text) => {
        node.textContent = text;
        node.classList.remove('hidden');
    };

    const submit = (form, output, send) => {
        form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button');
            button.disabled = true;
            try {
                show(output, await send());
            } catch (error) {
                show(output, error instanceof ApiError ? error.message : t('err_generic'));
            } finally {
                button.disabled = false;
            }
        });
    };

    submit(document.getElementById('widget-ask'), document.getElementById('widget-answer'), async () => {
        const question = document.getElementById('widget-question').value.trim();
        return (await apiRequest(`${base}/ask`, { method: 'POST', body: { question } })).data.answer;
    });

    const form = document.getElementById('widget-message');
    submit(form, document.getElementById('widget-sent'), async () => {
        const response = await apiRequest(`${base}/messages`, { method: 'POST', body: Object.fromEntries(new FormData(form)) });
        form.reset();
        return response.message;
    });
}
