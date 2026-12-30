import { ApiError, apiRequest, setAuth } from '../lib/api';
import { t } from '../lib/i18n';
import { showToast } from '../lib/toast';

export function initAuthPage() {
    const body = document.body;
    let mode = body.dataset.initialMode === 'register' ? 'register' : 'login';

    const form = document.getElementById('auth-form');
    const heading = document.getElementById('auth-heading');
    const subheading = document.getElementById('auth-subheading');
    const submitBtn = document.getElementById('auth-submit-btn');
    const registerNote = document.getElementById('register-note');
    const errorAlert = document.getElementById('auth-error-alert');
    const nameGroup = document.getElementById('field-name-group');
    const confirmGroup = document.getElementById('field-password-confirm-group');
    const nameInput = document.getElementById('auth-name');
    const emailInput = document.getElementById('auth-email');
    const passwordInput = document.getElementById('auth-password');
    const confirmInput = document.getElementById('auth-password-confirmation');
    const tabs = document.querySelectorAll('[data-auth-tab]');
    const companyGroup = document.getElementById('field-company-group');
    const companyInput = document.getElementById('auth-company');
    const organization = body.dataset.organization || '';

    const clearErrors = () => {
        if (errorAlert) {
            errorAlert.classList.add('hidden');
            errorAlert.textContent = '';
        }
        document.querySelectorAll('[data-field-error]').forEach((el) => {
            el.classList.add('hidden');
            el.textContent = '';
        });
        [nameInput, emailInput, passwordInput, confirmInput, companyInput].forEach((input) => {
            input?.classList.remove('input-error');
        });
    };

    const setMode = (nextMode) => {
        mode = nextMode === 'register' ? 'register' : 'login';
        const isRegister = mode === 'register';

        clearErrors();

        nameGroup?.classList.toggle('hidden', !isRegister);
        confirmGroup?.classList.toggle('hidden', !isRegister);
        registerNote?.classList.toggle('hidden', !isRegister);
        companyGroup?.classList.toggle('hidden', !isRegister);
        document.getElementById('forgot-link')?.classList.toggle('hidden', isRegister);
        if (isRegister) document.getElementById('field-code-group')?.classList.add('hidden');

        if (nameInput) nameInput.required = isRegister;
        if (confirmInput) confirmInput.required = isRegister;
        if (passwordInput) {
            passwordInput.setAttribute('autocomplete', isRegister ? 'new-password' : 'current-password');
        }

        if (heading) heading.textContent = t(isRegister ? 'auth_heading_register' : 'auth_heading_login');
        if (subheading) subheading.textContent = t(isRegister ? 'auth_sub_register' : 'auth_sub_login');
        if (submitBtn) submitBtn.textContent = t(isRegister ? 'auth_btn_register' : 'auth_btn_login');

        tabs.forEach((tab) => {
            const active = tab.dataset.authTab === mode;
            tab.setAttribute('aria-selected', String(active));
            tab.classList.toggle('bg-base-100', active);
            tab.classList.toggle('text-base-content', active);
            tab.classList.toggle('shadow-xs', active);
            tab.classList.toggle('text-base-content/65', !active);
        });

        const registerUrl = organization ? `/register/${organization}` : '/register';
        const url = isRegister ? registerUrl : '/login';
        if (window.location.pathname !== url) {
            window.history.replaceState({}, '', url);
        }
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => setMode(tab.dataset.authTab));
    });

    setMode(mode);

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors();

        if (!submitBtn) return;
        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = t(mode === 'register' ? 'auth_btn_registering' : 'auth_btn_logging_in');

        try {
            const isRegister = mode === 'register';
            const payload = isRegister
                ? {
                      name: nameInput?.value.trim() || '',
                      email: emailInput?.value.trim() || '',
                      password: passwordInput?.value || '',
                      password_confirmation: confirmInput?.value || '',
                      ...(organization ? { organization } : {}),
                      ...(companyInput?.value.trim() ? { company_name: companyInput.value.trim() } : {}),
                  }
                : {
                      email: emailInput?.value.trim() || '',
                      password: passwordInput?.value || '',
                      code: document.getElementById('auth-code')?.value.trim() || '',
                      device_name: 'web-dashboard',
                  };

            const data = await apiRequest(isRegister ? '/api/register' : '/api/login', {
                method: 'POST',
                body: payload,
            });

            setAuth(data.token, data.user);
            showToast(t(isRegister ? 'auth_success_register' : 'auth_success_login'), 'success');

            window.setTimeout(() => {
                window.location.href = '/dashboard';
            }, 300);
        } catch (error) {
            const message = error instanceof ApiError ? error.message : t('auth_failed');
            if (errorAlert) {
                errorAlert.textContent = message;
                errorAlert.classList.remove('hidden');
            }
            if (error instanceof ApiError && error.errors) {
                if (error.errors.code) document.getElementById('field-code-group')?.classList.remove('hidden');
                for (const [field, messages] of Object.entries(error.errors)) {
                    const target = document.querySelector(`[data-field-error="${field}"]`);
                    if (target && Array.isArray(messages) && messages.length > 0) {
                        target.textContent = String(messages[0]);
                        target.classList.remove('hidden');
                    }
                    const input = form.querySelector(`[name="${field}"]`);
                    input?.classList.add('input-error');
                }
            }
            showToast(message, 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    });
}
