import { el } from './dom';
import { t, translatePriority, translateSentiment, translateStatus } from './i18n';

const ALLOWED_STATUSES = new Set(['open', 'in_progress', 'resolved', 'closed']);
const ALLOWED_PRIORITIES = new Set(['low', 'medium', 'high', 'urgent']);
const ALLOWED_SENTIMENTS = new Set(['positive', 'neutral', 'negative', 'angry']);

export function createStatusBadge(status) {
    const key = ALLOWED_STATUSES.has(status) ? status : 'open';
    return el(
        'span',
        { className: `status-pill badge-status-${key}` },
        [
            el('span', { className: 'pill-dot', 'aria-hidden': 'true' }),
            translateStatus(key),
        ]
    );
}

export function createPriorityBadge(priority) {
    const key = ALLOWED_PRIORITIES.has(priority) ? priority : 'medium';
    return el(
        'span',
        { className: `priority-pill badge-priority-${key}` },
        [
            el('span', { className: 'pill-dot', 'aria-hidden': 'true' }),
            translatePriority(key),
        ]
    );
}

export function createSentimentBadge(sentiment) {
    if (!ALLOWED_SENTIMENTS.has(sentiment)) {
        return null;
    }
    const label = `${t('sentiment_label')}: ${translateSentiment(sentiment)}`;
    return el(
        'span',
        {
            className: `sentiment-pill badge-sentiment-${sentiment}`,
            'aria-label': label,
        },
        [
            el('span', { className: 'pill-dot', 'aria-hidden': 'true' }),
            label,
        ]
    );
}
