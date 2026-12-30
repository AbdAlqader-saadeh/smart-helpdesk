import { ApiError, apiRequest } from '../lib/api';
import { clear, el } from '../lib/dom';
import { t, translatePriority, translateSentiment, translateStatus } from '../lib/i18n';
import { showToast } from '../lib/toast';

const fail = (error) => showToast(error instanceof ApiError ? error.message : t('action_failed'), 'error');

const PRIORITIES = ['low', 'medium', 'high', 'urgent'];
const STATUSES = ['open', 'in_progress', 'resolved', 'closed'];
const FIELDS = ['priority', 'category', 'sentiment', 'status', 'channel', 'title', 'description'];
const TEXT_FIELDS = ['title', 'description'];
const ACTIONS = ['set_priority', 'set_status', 'assign_team', 'assign_agent', 'add_note'];
const FIXED_VALUES = {
    priority: PRIORITIES.map((v) => [v, () => translatePriority(v)]),
    status: STATUSES.map((v) => [v, () => translateStatus(v)]),
    sentiment: ['positive', 'neutral', 'negative', 'angry'].map((v) => [v, () => translateSentiment(v)]),
    channel: ['web', 'email', 'telegram', 'whatsapp', 'widget'].map((v) => [v, () => t(`channel_name_${v}`)]),
};

const selectOf = (pairs, label, value) => {
    const select = el('select', { className: 'select select-bordered select-xs', 'aria-label': label },
        pairs.map(([v, text]) => el('option', { value: v, text })));
    if (value !== undefined) select.value = String(value);
    return select;
};

const removeButton = (row) => el('button', {
    type: 'button',
    className: 'btn btn-ghost btn-xs text-error',
    'aria-label': t('remove'),
    text: '✕',
    onClick: () => row.remove(),
});

export function initAutomation() {
    initRules();
    initBusinessHours();
    initRetention();
}

function initRules() {
    const list = document.getElementById('rules-list');
    const form = document.getElementById('rule-form');
    if (!form) return;

    const name = document.getElementById('rule-name');
    const trigger = document.getElementById('rule-trigger');
    const conditions = document.getElementById('rule-conditions');
    const actions = document.getElementById('rule-actions');
    const cancel = document.getElementById('rule-cancel');
    let teams = [];
    let staff = [];
    let editing = null;

    const loadChoices = async () => {
        const [teamsRes, staffRes] = await Promise.all([apiRequest('/api/teams'), apiRequest('/api/staff')]);
        teams = teamsRes.data;
        staff = staffRes.data;
    };

    const actionChoices = (type) => {
        if (type === 'set_priority') return FIXED_VALUES.priority.map(([v, label]) => [v, label()]);
        if (type === 'set_status') return FIXED_VALUES.status.map(([v, label]) => [v, label()]);
        if (type === 'assign_team') return teams.map((team) => [team.id, team.name]);
        if (type === 'assign_agent') return staff.map((user) => [user.id, user.name]);
        return null;
    };

    const conditionRow = (condition = { field: 'priority' }) => {
        const row = el('div', { className: 'flex flex-wrap items-center gap-1.5' });
        const field = selectOf(FIELDS.map((f) => [f, t(`field_${f}`)]), t('rule_field'), condition.field);

        const render = (current = {}) => {
            const isText = TEXT_FIELDS.includes(field.value);
            const operators = isText ? ['contains'] : ['is', 'is_not'];
            const operator = selectOf(operators.map((o) => [o, t(`operator_${o}`)]), t('rule_operator'), current.operator);
            const fixed = FIXED_VALUES[field.value];
            const value = fixed
                ? selectOf(fixed.map(([v, label]) => [v, label()]), t('rule_value'), current.value)
                : el('input', {
                    className: 'input input-bordered input-xs flex-1 bg-base-100',
                    dir: 'auto',
                    maxlength: 200,
                    required: true,
                    list: field.value === 'category' ? 'rule-categories' : null,
                    'aria-label': t('rule_value'),
                    value: current.value,
                });
            clear(row);
            row.append(field, operator, value, removeButton(row));
            row.read = () => ({ field: field.value, operator: operator.value, value: value.value.trim() });
        };

        field.addEventListener('change', () => render());
        render(condition);
        return row;
    };

    const actionRow = (action = { type: 'set_priority' }) => {
        const row = el('div', { className: 'flex flex-wrap items-center gap-1.5' });
        const type = selectOf(ACTIONS.map((a) => [a, t(`action_${a}`)]), t('rule_action'), action.type);

        const render = (current) => {
            const choices = actionChoices(type.value);
            const value = choices
                ? selectOf(choices, t('rule_value'), current)
                : el('textarea', {
                    className: 'textarea textarea-bordered textarea-xs flex-1 bg-base-100',
                    dir: 'auto',
                    maxlength: 4000,
                    required: true,
                    'aria-label': t('rule_value'),
                });
            if (!choices && current) value.value = current;
            clear(row);
            row.append(type, value, removeButton(row));
            row.read = () => ({ type: type.value, value: value.value.trim() });
        };

        type.addEventListener('change', () => render());
        render(action.value);
        return row;
    };

    const reset = () => {
        editing = null;
        form.reset();
        clear(conditions);
        clear(actions);
        actions.appendChild(actionRow());
        cancel.classList.add('hidden');
    };

    const describe = (rule) => {
        const when = rule.conditions.map((c) => {
            const fixed = FIXED_VALUES[c.field]?.find(([v]) => v === c.value);
            return `${t(`field_${c.field}`)} ${t(`operator_${c.operator}`)} ${fixed ? fixed[1]() : c.value}`;
        });
        const then = rule.actions.map((a) => {
            const choice = actionChoices(a.type)?.find(([v]) => String(v) === String(a.value));
            return `${t(`action_${a.type}`)}: ${choice ? choice[1] : a.value}`;
        });
        return `${t(`trigger_${rule.trigger}`)}${when.length ? ` (${when.join(' + ')})` : ''} — ${then.join(' + ')}`;
    };

    const button = (text, onClick, extra = '') => el('button', { type: 'button', className: `btn btn-ghost btn-xs ${extra}`, text, onClick });

    const ruleItem = (rule) => el('li', { className: 'border saas-border rounded-lg p-3 space-y-1' }, [
        el('div', { className: 'flex items-center justify-between gap-2' }, [
            el('label', { className: 'flex items-center gap-2 min-w-0' }, [
                el('input', {
                    type: 'checkbox',
                    className: 'toggle toggle-xs',
                    checked: rule.is_active,
                    'aria-label': `${t('rule_active')} ${rule.name}`,
                    onChange: (event) => apiRequest(`/api/automation-rules/${rule.id}`, { method: 'PATCH', body: { is_active: event.target.checked } })
                        .then(load)
                        .catch(fail),
                }),
                el('span', { dir: 'auto', className: 'font-medium truncate', text: rule.name }),
            ]),
            el('div', { className: 'flex shrink-0' }, [
                button(t('edit_rule'), () => {
                    editing = rule.id;
                    name.value = rule.name;
                    trigger.value = rule.trigger;
                    clear(conditions);
                    clear(actions);
                    rule.conditions.forEach((c) => conditions.appendChild(conditionRow(c)));
                    rule.actions.forEach((a) => actions.appendChild(actionRow(a)));
                    cancel.classList.remove('hidden');
                    name.focus();
                }),
                button(t('remove'), () => {
                    if (!window.confirm(t('delete_rule_confirm', { name: rule.name }))) return;
                    apiRequest(`/api/automation-rules/${rule.id}`, { method: 'DELETE' })
                        .then(() => {
                            if (editing === rule.id) reset();
                            return load();
                        })
                        .catch(fail);
                }, 'text-error'),
            ]),
        ]),
        el('p', { dir: 'auto', className: 'text-base-content/60 break-words', text: describe(rule) }),
    ]);

    const load = async () => {
        const [{ data }] = await Promise.all([apiRequest('/api/automation-rules'), loadChoices()]);
        clear(list);
        data.forEach((rule) => list.appendChild(ruleItem(rule)));
        if (data.length === 0) list.appendChild(el('li', { className: 'text-base-content/55', text: t('no_rules') }));
    };

    document.getElementById('rule-add-condition').addEventListener('click', () => conditions.appendChild(conditionRow()));
    // Teams may have been added on this page since it loaded.
    document.getElementById('rule-add-action').addEventListener('click', () => loadChoices()
        .then(() => actions.appendChild(actionRow()))
        .catch(fail));
    cancel.addEventListener('click', reset);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const body = {
            name: name.value.trim(),
            trigger: trigger.value,
            conditions: [...conditions.children].map((row) => row.read()),
            actions: [...actions.children].map((row) => row.read()),
        };
        try {
            await apiRequest(editing ? `/api/automation-rules/${editing}` : '/api/automation-rules', { method: editing ? 'PATCH' : 'POST', body });
            showToast(t('rule_saved'), 'success');
            reset();
            await load();
        } catch (error) {
            fail(error);
        }
    });

    load().then(reset).catch(fail);
}

function initBusinessHours() {
    const form = document.getElementById('hours-form');
    if (!form) return;

    const timezone = document.getElementById('hours-timezone');
    const holidays = document.getElementById('hours-holidays');
    const status = document.getElementById('hours-status');
    const rows = [...form.querySelectorAll('[data-day]')];
    const own = Intl.DateTimeFormat().resolvedOptions().timeZone;
    const zones = [...new Set(['UTC', own, ...(Intl.supportedValuesOf?.('timeZone') ?? [])])].filter(Boolean);
    zones.forEach((zone) => timezone.appendChild(el('option', { value: zone, text: zone })));

    const show = (schedule) => {
        status.textContent = schedule ? t('hours_custom') : t('hours_always');
        const zone = schedule?.timezone || own || 'UTC';
        if (!zones.includes(zone)) timezone.appendChild(el('option', { value: zone, text: zone }));
        timezone.value = zone;
        holidays.value = (schedule?.holidays ?? []).join('\n');
        rows.forEach((row) => {
            const day = schedule?.days.find((d) => d.day === Number(row.dataset.day));
            // Without a schedule, suggest Sunday to Thursday.
            row.querySelector('[data-open-day]').checked = schedule ? Boolean(day) : Number(row.dataset.day) <= 4;
            row.querySelector('[data-from]').value = day?.open ?? '09:00';
            row.querySelector('[data-to]').value = day ? day.close.replace('24:00', '23:59') : '17:00';
        });
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const body = {
            timezone: timezone.value,
            days: rows.filter((row) => row.querySelector('[data-open-day]').checked).map((row) => ({
                day: Number(row.dataset.day),
                open: row.querySelector('[data-from]').value,
                close: row.querySelector('[data-to]').value,
            })),
            holidays: holidays.value.split(/[\s,]+/).filter(Boolean),
        };
        try {
            const { data } = await apiRequest('/api/business-hours', { method: 'PUT', body });
            show(data);
            showToast(t('hours_saved'), 'success');
        } catch (error) {
            fail(error);
        }
    });

    document.getElementById('hours-reset').addEventListener('click', () => apiRequest('/api/business-hours', { method: 'DELETE' })
        .then(() => {
            show(null);
            showToast(t('hours_saved'), 'success');
        })
        .catch(fail));

    apiRequest('/api/business-hours').then(({ data }) => show(data)).catch(fail);
}

function initRetention() {
    const form = document.getElementById('retention-form');
    if (!form) return;
    const input = document.getElementById('retention-days');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const days = input.value === '' ? null : Number(input.value);
        if (days !== null && !window.confirm(t('retention_confirm', { days }))) return;
        try {
            await apiRequest('/api/retention', { method: 'PUT', body: { closed_ticket_days: days } });
            showToast(t('retention_saved'), 'success');
        } catch (error) {
            fail(error);
        }
    });

    apiRequest('/api/retention').then(({ data }) => {
        input.value = data.closed_ticket_days ?? '';
    }).catch(fail);
}
