@extends('layouts.app')

@section('title', __('ui.auth_title'))
@section('page', 'auth')
@section('body-attrs')data-initial-mode="{{ $initialMode ?? 'login' }}" data-organization="{{ isset($company) ? $company->slug : '' }}"@endsection

@section('content')
<main id="main-content" class="min-h-screen flex flex-col items-center justify-center px-4 py-12 relative">
    <div class="fixed top-4 end-4 flex items-center gap-1.5">
        <button
            type="button"
            data-locale-toggle
            data-next-locale="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}"
            aria-label="{{ __('ui.switch_language_aria') }}"
            class="btn btn-ghost btn-sm text-xs font-medium"
        >
            {{ __('ui.switch_language') }}
        </button>
        <button
            type="button"
            data-theme-toggle
            aria-pressed="false"
            aria-label="{{ __('ui.toggle_dark_mode') }}"
            class="btn btn-ghost btn-sm btn-square"
        >
            <svg data-theme-icon="sun" class="w-4 h-4 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="4"/>
                <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
            </svg>
            <svg data-theme-icon="moon" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/>
            </svg>
        </button>
    </div>

    <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-semibold text-sm tracking-tight mb-6">
        <span class="w-8 h-8 rounded-lg bg-primary text-primary-content flex items-center justify-center">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 6h16"/>
                <path d="M4 12h10"/>
                <path d="M4 18h14"/>
                <circle cx="19" cy="12" r="2" fill="currentColor" stroke="none"/>
            </svg>
        </span>
        <span>{{ __('ui.brand') }}</span>
    </a>

    <div class="w-full max-w-sm saas-surface p-6 sm:p-7 space-y-5">
        <div class="text-center space-y-1">
            <h1 id="auth-heading" class="text-lg font-semibold tracking-tight">{{ __('ui.auth_heading_login') }}</h1>
            <p id="auth-subheading" class="text-sm text-base-content/60">{{ __('ui.auth_subheading_login') }}</p>
        </div>

        <div role="tablist" aria-label="{{ __('ui.auth_mode_aria') }}" class="grid grid-cols-2 p-1 rounded-lg bg-base-200 border saas-border text-sm">
            <button
                type="button"
                role="tab"
                id="tab-login"
                data-auth-tab="login"
                aria-selected="true"
                class="py-1.5 rounded-md font-medium transition-colors duration-150 bg-base-100 text-base-content shadow-xs"
            >
                {{ __('ui.sign_in') }}
            </button>
            <button
                type="button"
                role="tab"
                id="tab-register"
                data-auth-tab="register"
                aria-selected="false"
                class="py-1.5 rounded-md font-medium transition-colors duration-150 text-base-content/65 hover:text-base-content"
            >
                {{ __('ui.create_account') }}
            </button>
        </div>

        <div id="auth-error-alert" role="alert" class="hidden rounded-lg border border-error/30 bg-error/10 px-3.5 py-2.5 text-sm text-error"></div>

        <form id="auth-form" novalidate class="space-y-4">
            <div id="field-name-group" class="hidden space-y-1.5">
                <label for="auth-name" class="block text-xs font-medium text-base-content/80">{{ __('ui.full_name') }}</label>
                <input
                    id="auth-name"
                    name="name"
                    type="text"
                    autocomplete="name"
                    placeholder="{{ __('ui.full_name_placeholder') }}"
                    class="input input-bordered w-full input-sm h-9 bg-base-100"
                >
                <p data-field-error="name" class="hidden text-xs text-error"></p>
            </div>

            @isset($company)
                <p class="text-xs text-center font-medium text-base-content/70">{{ __('ui.joining_company', ['company' => $company->name]) }}</p>
            @else
                <div id="field-company-group" class="hidden space-y-1.5">
                    <label for="auth-company" class="block text-xs font-medium text-base-content/80">{{ __('ui.company_name') }}</label>
                    <input
                        id="auth-company"
                        name="company_name"
                        type="text"
                        autocomplete="organization"
                        placeholder="{{ __('ui.company_name_placeholder') }}"
                        class="input input-bordered w-full input-sm h-9 bg-base-100"
                    >
                    <p data-field-error="company_name" class="hidden text-xs text-error"></p>
                </div>
            @endisset

            <div class="space-y-1.5">
                <label for="auth-email" class="block text-xs font-medium text-base-content/80">{{ __('ui.email') }}</label>
                <input
                    id="auth-email"
                    name="email"
                    type="email"
                    required
                    autocomplete="email"
                    dir="ltr"
                    placeholder="{{ __('ui.email_placeholder') }}"
                    class="input input-bordered w-full input-sm h-9 bg-base-100"
                >
                <p data-field-error="email" class="hidden text-xs text-error"></p>
            </div>

            <div class="space-y-1.5">
                <label for="auth-password" class="block text-xs font-medium text-base-content/80">{{ __('ui.password') }}</label>
                <input
                    id="auth-password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="{{ __('ui.password_placeholder') }}"
                    class="input input-bordered w-full input-sm h-9 bg-base-100"
                >
                <p data-field-error="password" class="hidden text-xs text-error"></p>
            </div>

            <div id="field-code-group" class="hidden space-y-1.5">
                <label for="auth-code" class="block text-xs font-medium text-base-content/80">{{ __('ui.two_factor_code') }}</label>
                <input id="auth-code" name="code" type="text" maxlength="20" autocomplete="one-time-code" dir="ltr" class="input input-bordered w-full input-sm h-9 bg-base-100">
                <p data-field-error="code" class="hidden text-xs text-error"></p>
            </div>

            <a href="{{ url('/sso') }}" class="block text-xs link text-base-content/60">{{ __('ui.sso_heading') }}</a>

            <a id="forgot-link" href="{{ route('password.request') }}" class="block text-xs link text-base-content/60">{{ __('ui.forgot_password') }}</a>

            <div id="field-password-confirm-group" class="hidden space-y-1.5">
                <label for="auth-password-confirmation" class="block text-xs font-medium text-base-content/80">{{ __('ui.confirm_password') }}</label>
                <input
                    id="auth-password-confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    placeholder="{{ __('ui.confirm_password_placeholder') }}"
                    class="input input-bordered w-full input-sm h-9 bg-base-100"
                >
                <p data-field-error="password_confirmation" class="hidden text-xs text-error"></p>
            </div>

            <button type="submit" id="auth-submit-btn" class="btn btn-primary btn-sm h-9 w-full">
                {{ __('ui.sign_in') }}
            </button>
        </form>

        <p id="register-note" class="hidden text-xs text-center text-base-content/55">
            {{ __('ui.register_role_note_before') }}
            <span class="font-medium text-base-content/80">{{ __('ui.register_role_note_role') }}</span>
            {{ __('ui.register_role_note_after') }}
        </p>
    </div>

    <a href="{{ route('home') }}" class="mt-6 inline-flex items-center gap-1.5 text-xs text-base-content/55 hover:text-base-content transition-colors duration-150">
        <svg class="w-3.5 h-3.5 rotate-180 rtl:rotate-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M5 12h14"/>
            <path d="M13 5l7 7-7 7"/>
        </svg>
        {{ __('ui.back_to_landing') }}
    </a>
</main>
@endsection
