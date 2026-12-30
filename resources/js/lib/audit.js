import { translateCategory } from './category';
import { el, formatFullDate } from './dom';
import { t, translatePriority, translateStatus } from './i18n';

/** One audit entry as a list item. Uses text nodes only. */
export function auditItem(entry, { withSubject = false } = {}) {
    const changes = Object.entries(entry.changes || {}).map(([field, value]) => {
        const label = t(`field_${field}`);
        if (value && typeof value === 'object') {
            const show = (v) => {
                if (v === null || v === undefined) return '—';
                if (field === 'status') return translateStatus(v);
                if (field === 'priority') return translatePriority(v);
                if (field === 'category') return translateCategory(v);
                return String(v);
            };
            return `${label}: ${show(value.from)} ← ${show(value.to)}`.replace('←', t('audit_arrow'));
        }
        return value === 'changed' ? `${label}: ${t('audit_changed')}` : `${label}: ${value}`;
    });

    const subject = withSubject && entry.ticket_id ? ` #${entry.ticket_id}` : '';

    return el('li', { className: 'border-s-2 saas-border ps-2.5 space-y-0.5' }, [
        el('p', { className: 'font-medium', text: `${t(`audit_${entry.action.replace('.', '_')}`)}${subject}` }),
        ...changes.map((line) => el('p', { dir: 'auto', className: 'text-base-content/70 break-words', text: line })),
        el('p', {
            className: 'text-base-content/45',
            text: `${entry.user?.name || t('audit_system')} · ${formatFullDate(entry.created_at)}`,
        }),
    ]);
}
