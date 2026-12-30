@extends('layouts.app')

@section('title', __('ui.security_heading'))
@section('page', 'security')

@section('content')
<div class="min-h-screen flex bg-base-200">
    @include('partials.sidebar', ['activeNav' => 'security'])

    <div class="flex-1 min-w-0 lg:ps-64 flex flex-col">
        <header class="sticky top-0 z-20 h-14 px-4 sm:px-6 bg-base-100/90 backdrop-blur-md border-b saas-border flex items-center gap-3">
            <button type="button" id="sidebar-open-btn" class="btn btn-ghost btn-sm btn-square lg:hidden" aria-label="{{ __('ui.open_menu') }}" aria-controls="app-sidebar" aria-expanded="false">☰</button>
            <h1 class="text-sm font-semibold tracking-tight">{{ __('ui.security_heading') }}</h1>
        </header>

        <main id="main-content" class="p-4 sm:p-6 space-y-5 max-w-xl w-full">
            <section class="saas-surface p-5 space-y-4" aria-label="{{ __('ui.two_factor_heading') }}">
                <h2 class="text-sm font-semibold">{{ __('ui.two_factor_heading') }}</h2>
                <p id="two-factor-status" class="text-sm text-base-content/70"></p>

                <form id="two-factor-password-form" class="hidden flex flex-wrap gap-2">
                    <input id="two-factor-password" type="password" required autocomplete="current-password" placeholder="{{ __('ui.password') }}" aria-label="{{ __('ui.password') }}" class="input input-bordered input-sm h-9 flex-1 bg-base-100">
                    <button type="submit" id="two-factor-password-btn" class="btn btn-primary btn-sm h-9"></button>
                </form>

                <div id="two-factor-setup" class="hidden space-y-3">
                    <p class="text-sm">{{ __('ui.two_factor_scan') }}</p>
                    <img id="two-factor-qr" alt="{{ __('ui.two_factor_qr_alt') }}" width="220" height="220" class="bg-white rounded-lg">
                    <code id="two-factor-secret" dir="ltr" class="block text-xs break-all"></code>
                    <form id="two-factor-confirm-form" class="flex gap-2">
                        <input id="two-factor-code" type="text" required inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" dir="ltr" placeholder="123456" aria-label="{{ __('ui.two_factor_code') }}" class="input input-bordered input-sm h-9 flex-1 bg-base-100">
                        <button type="submit" class="btn btn-primary btn-sm h-9">{{ __('ui.confirm') }}</button>
                    </form>
                </div>

                <div id="two-factor-codes" class="hidden space-y-2">
                    <p class="text-sm font-medium">{{ __('ui.recovery_codes_note') }}</p>
                    <ul id="two-factor-codes-list" dir="ltr" class="grid grid-cols-2 gap-1 text-sm font-mono"></ul>
                </div>
            </section>

            <section id="mcp-section" class="hidden saas-surface p-5 space-y-3" aria-label="MCP">
                <h2 class="text-sm font-semibold">{{ __('ui.mcp_heading') }}</h2>
                <p class="text-xs text-base-content/60">{{ __('ui.mcp_hint') }}</p>
                <form id="mcp-form" class="flex flex-wrap gap-2">
                    <input id="mcp-password" type="password" required autocomplete="current-password" placeholder="{{ __('ui.password') }}" aria-label="{{ __('ui.password') }}" class="input input-bordered input-sm h-9 flex-1 bg-base-100">
                    <button type="submit" class="btn btn-primary btn-sm h-9">{{ __('ui.mcp_create') }}</button>
                    <button type="button" id="mcp-revoke" class="btn btn-ghost btn-sm h-9 text-error">{{ __('ui.mcp_revoke') }}</button>
                </form>
                <pre id="mcp-result" dir="ltr" class="hidden text-xs whitespace-pre-wrap break-all select-all rounded-lg border saas-border p-2"></pre>
            </section>
        </main>
    </div>
</div>
@endsection
