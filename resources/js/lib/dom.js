import { getLocale, t } from './i18n';

/**
 * Safe DOM helpers. Never use innerHTML / outerHTML / insertAdjacentHTML with dynamic data.
 */

export function el(tag, attrs = {}, children = []) {
    const node = document.createElement(tag);

    for (const [key, value] of Object.entries(attrs || {})) {
        if (value === null || value === undefined || value === false) {
            continue;
        }
        if (key === 'className') {
            node.className = String(value);
        } else if (key === 'text') {
            node.textContent = String(value);
        } else if (key === 'dataset' && typeof value === 'object') {
            for (const [dk, dv] of Object.entries(value)) {
                if (dv !== null && dv !== undefined) {
                    node.dataset[dk] = String(dv);
                }
            }
        } else if (key.startsWith('on') && typeof value === 'function') {
            node.addEventListener(key.slice(2).toLowerCase(), value);
        } else if (value === true) {
            node.setAttribute(key, '');
        } else {
            node.setAttribute(key, String(value));
        }
    }

    const list = Array.isArray(children) ? children : [children];
    for (const child of list) {
        if (child === null || child === undefined || child === false) {
            continue;
        }
        if (typeof child === 'string' || typeof child === 'number') {
            node.appendChild(document.createTextNode(String(child)));
        } else if (child instanceof Node) {
            node.appendChild(child);
        }
    }

    return node;
}

export function clear(node) {
    if (node) {
        node.replaceChildren();
    }
}

export function cloneIcon(name) {
    const template = document.querySelector(`template[data-icon="${name}"]`);
    if (!template || !template.content.firstElementChild) {
        return null;
    }
    return template.content.firstElementChild.cloneNode(true);
}

export function humanizeLabel(value) {
    if (!value) {
        return t('unknown');
    }
    return String(value)
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (ch) => ch.toUpperCase());
}

export function formatRelativeTime(iso) {
    if (!iso) {
        return '—';
    }
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    const diffSeconds = Math.round((Date.now() - date.getTime()) / 1000);
    if (diffSeconds < 45) {
        return t('just_now');
    }
    if (diffSeconds < 3600) {
        return t('minutes_ago', { n: Math.round(diffSeconds / 60) });
    }
    if (diffSeconds < 86400) {
        return t('hours_ago', { n: Math.round(diffSeconds / 3600) });
    }
    if (diffSeconds < 604800) {
        return t('days_ago', { n: Math.round(diffSeconds / 86400) });
    }

    const localeTag = getLocale() === 'ar' ? 'ar-u-nu-latn' : 'en-US';
    return date.toLocaleDateString(localeTag, {
        month: 'short',
        day: 'numeric',
        year: date.getFullYear() !== new Date().getFullYear() ? 'numeric' : undefined,
    });
}

export function formatFullDate(iso) {
    if (!iso) {
        return '—';
    }
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return '—';
    }
    const localeTag = getLocale() === 'ar' ? 'ar-u-nu-latn' : 'en-US';
    return date.toLocaleString(localeTag, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

export function getInitials(name) {
    const parts = String(name || 'U')
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    if (parts.length === 0) {
        return 'U';
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}
