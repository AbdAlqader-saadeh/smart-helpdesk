import { getLocale, t } from './i18n';

const TOKEN_KEY = 'helpdesk_token';
const USER_KEY = 'helpdesk_user';

export class ApiError extends Error {
    constructor(status, message, errors = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.errors = errors;
    }
}

export function getToken() {
    try {
        return localStorage.getItem(TOKEN_KEY) || '';
    } catch {
        return '';
    }
}

export function setAuth(token, user) {
    try {
        if (token) {
            localStorage.setItem(TOKEN_KEY, token);
        }
        if (user) {
            localStorage.setItem(USER_KEY, JSON.stringify(user));
        }
    } catch {
        // Ignore storage errors (e.g. private browsing restrictions).
    }
}

export function clearAuth() {
    try {
        localStorage.removeItem(TOKEN_KEY);
        localStorage.removeItem(USER_KEY);
    } catch {
        // Ignore storage errors.
    }
}

export function getCachedUser() {
    try {
        const raw = localStorage.getItem(USER_KEY);
        return raw ? JSON.parse(raw) : null;
    } catch {
        return null;
    }
}

export async function apiRequest(path, options = {}) {
    const token = getToken();
    const locale = getLocale();
    const headers = {
        Accept: 'application/json',
        'X-Locale': locale,
        'Accept-Language': locale,
        ...(options.headers || {}),
    };

    if (token) {
        headers.Authorization = `Bearer ${token}`;
    }

    let body = options.body;
    if (body !== undefined && body !== null && !(body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify(body);
    }

    let response;
    try {
        response = await fetch(path, {
            method: options.method || 'GET',
            headers,
            body,
        });
    } catch {
        throw new ApiError(0, t('network_error'));
    }

    if (response.status === 204) {
        return null;
    }

    let payload = null;
    const contentType = response.headers.get('content-type') || '';
    if (contentType.includes('application/json')) {
        try {
            payload = await response.json();
        } catch {
            payload = null;
        }
    }

    if (!response.ok) {
        if (response.status === 401 && path !== '/api/login') {
            clearAuth();
        }

        const message =
            (payload && typeof payload.message === 'string' && payload.message) ||
            defaultErrorMessage(response.status);
        const errors = payload && typeof payload.errors === 'object' && payload.errors ? payload.errors : {};

        throw new ApiError(response.status, message, errors);
    }

    return payload;
}

function defaultErrorMessage(status) {
    if (status === 401) return t('err_401');
    if (status === 403) return t('err_403');
    if (status === 404) return t('err_404');
    if (status === 422) return t('err_422');
    if (status >= 500) return t('err_500');
    return t('err_generic');
}

export async function fetchCurrentUser() {
    if (!getToken()) {
        return null;
    }
    try {
        const user = await apiRequest('/api/user');
        setAuth(getToken(), user);
        return user;
    } catch (error) {
        if (error instanceof ApiError && error.status === 401) {
            return null;
        }
        throw error;
    }
}
