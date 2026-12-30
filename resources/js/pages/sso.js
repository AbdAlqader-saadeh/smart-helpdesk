import { setAuth } from '../lib/api';

export function initSsoPage() {
    const result = document.getElementById('sso-result');
    if (result) {
        setAuth(result.dataset.token, JSON.parse(result.dataset.user));
        result.removeAttribute('data-token');
        window.location.replace('/dashboard');
        return;
    }

    document.getElementById('sso-form')?.addEventListener('submit', (event) => {
        event.preventDefault();
        const company = document.getElementById('sso-org').value.trim().toLowerCase();
        if (company) window.location.href = `/sso/${encodeURIComponent(company)}`;
    });
}
