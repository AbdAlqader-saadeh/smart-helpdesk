import { ApiError, apiRequest, fetchCurrentUser } from '../lib/api';
import { translateCategory } from '../lib/category';
import { el } from '../lib/dom';
import { t } from '../lib/i18n';
import { renderSidebarUser } from '../lib/sidebar';

/** Horizontal bars in plain HTML: no chart library to download. */
const chart = (title, rows) => {
    const max = Math.max(1, ...rows.map(([, count]) => count));

    return el('section', { className: 'saas-surface p-4 space-y-2' }, [
        el('h2', { className: 'text-sm font-semibold', text: title }),
        ...rows.map(([label, count]) => {
            const bar = el('div', { className: 'h-2 rounded-full bg-primary' });
            bar.style.width = `${(count / max) * 100}%`;

            return el('div', { className: 'flex items-center gap-2 text-xs' }, [
                el('span', { className: 'w-24 truncate', dir: 'auto', text: label }),
                el('div', { className: 'flex-1' }, [bar]),
                el('span', { className: 'w-8 text-end tabular-nums', text: String(count) }),
            ]);
        }),
    ]);
};

export async function initAnalyticsPage() {
    const user = await fetchCurrentUser().catch(() => null);
    if (!user) {
        window.location.href = '/login';
        return;
    }
    renderSidebarUser(user);

    try {
        const { data } = await apiRequest('/api/analytics');
        const value = (number, suffix = '') => (number === null ? '—' : `${number}${suffix}`);
        const cards = [
            [t('an_total'), data.total],
            [t('an_first_response'), value(data.first_response_hours, ' h')],
            [t('an_resolution'), value(data.resolution_hours, ' h')],
            [t('an_late_response'), data.first_response_breaches],
            [t('an_late_resolution'), data.resolution_breaches],
            [`${t('an_csat')} (${data.csat_count})`, value(data.csat_average, ' / 5')],
        ];
        document.getElementById('analytics-cards').append(...cards.map(([label, number]) => el('div', { className: 'saas-surface p-4' }, [
            el('dt', { className: 'text-xs text-base-content/60', text: label }),
            el('dd', { className: 'text-xl font-semibold', dir: 'ltr', text: String(number) }),
        ])));
        document.getElementById('analytics-charts').append(
            chart(t('an_per_day'), data.per_day.filter((day) => day.count > 0).map((day) => [day.date.slice(5), day.count])),
            ...['status', 'priority', 'category', 'sentiment'].map((key) => chart(t(`an_${key}`), Object.entries(data[key])
                .map(([label, count]) => [key === 'category' ? translateCategory(label) : label, count]))),
        );
    } catch (error) {
        const node = document.getElementById('analytics-error');
        node.textContent = error instanceof ApiError ? error.message : t('err_generic');
        node.classList.remove('hidden');
    }
}
