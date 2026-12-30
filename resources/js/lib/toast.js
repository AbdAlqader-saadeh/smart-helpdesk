import { cloneIcon, el } from './dom';
import { t } from './i18n';

const TONE_CLASSES = {
    success: 'border-emerald-500/30 text-emerald-700 dark:text-emerald-300',
    error: 'border-error/35 text-error',
    info: 'border-primary/30 text-primary',
};

const TONE_ICONS = {
    success: 'check-circle',
    error: 'alert-circle',
    info: 'info',
};

export function showToast(message, tone = 'info', duration = null) {
    const container = document.getElementById('toast-container');
    if (!container) {
        return;
    }

    const timeout = duration ?? (tone === 'error' ? 5000 : 3500);
    const icon = cloneIcon(TONE_ICONS[tone] || 'info');
    const closeIcon = cloneIcon('x');

    const dismiss = () => {
        toast.classList.remove('toast-enter');
        toast.classList.add('toast-exit');
        window.setTimeout(() => toast.remove(), 160);
    };

    const toast = el(
        'div',
        {
            className: `pointer-events-auto toast-enter flex items-start gap-2.5 rounded-xl bg-base-100 border px-3.5 py-3 shadow-sm ${TONE_CLASSES[tone] || TONE_CLASSES.info}`,
            role: tone === 'error' ? 'alert' : 'status',
        },
        [
            icon ? el('span', { className: 'mt-0.5 shrink-0' }, icon) : null,
            el('p', {
                className: 'text-sm text-base-content leading-snug flex-1 min-w-0 break-words',
                text: message,
            }),
            el(
                'button',
                {
                    type: 'button',
                    className: 'btn btn-ghost btn-xs btn-square text-base-content/50 hover:text-base-content -mr-1 -mt-0.5',
                    'aria-label': t('dismiss'),
                    onClick: dismiss,
                },
                closeIcon
            ),
        ]
    );

    container.appendChild(toast);

    const timer = window.setTimeout(dismiss, timeout);
    toast.addEventListener('pointerenter', () => window.clearTimeout(timer), { once: true });
}
