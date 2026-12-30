import { t } from './i18n';

const THEME_KEY = 'helpdesk_theme';
const LIGHT = 'helpdesk-light';
const DARK = 'helpdesk-dark';

export function getTheme() {
    return document.documentElement.getAttribute('data-theme') === DARK ? DARK : LIGHT;
}

export function applyTheme(theme) {
    const resolved = theme === DARK ? DARK : LIGHT;
    document.documentElement.setAttribute('data-theme', resolved);

    try {
        localStorage.setItem(THEME_KEY, resolved);
    } catch {
        // Ignore storage errors.
    }

    const isDark = resolved === DARK;
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.setAttribute('aria-pressed', String(isDark));
        const sun = btn.querySelector('[data-theme-icon="sun"]');
        const moon = btn.querySelector('[data-theme-icon="moon"]');
        const label = btn.querySelector('[data-theme-label]');
        if (sun) sun.classList.toggle('hidden', !isDark);
        if (moon) moon.classList.toggle('hidden', isDark);
        if (label) label.textContent = isDark ? t('light_mode') : t('dark_mode');
    });
}

export function initTheme() {
    applyTheme(getTheme());

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            applyTheme(getTheme() === DARK ? LIGHT : DARK);
        });
    });
}
