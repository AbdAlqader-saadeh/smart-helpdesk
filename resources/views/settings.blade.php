@extends('layouts.app')

@section('title', __('ui.settings_heading'))
@section('page', 'settings')

@section('content')
<div class="min-h-screen flex bg-base-200">
    @include('partials.sidebar', ['activeNav' => 'settings'])

    <div class="flex-1 min-w-0 lg:ps-64 flex flex-col">
        <header class="sticky top-0 z-20 h-14 px-4 sm:px-6 bg-base-100/90 backdrop-blur-md border-b saas-border flex items-center gap-3">
            <button type="button" id="sidebar-open-btn" class="btn btn-ghost btn-sm btn-square lg:hidden" aria-label="{{ __('ui.open_menu') }}" aria-controls="app-sidebar" aria-expanded="false">☰</button>
            <h1 class="text-sm font-semibold tracking-tight">{{ __('ui.settings_heading') }}</h1>
        </header>

        <main id="main-content" class="p-4 sm:p-6 space-y-5 max-w-3xl w-full">
            <p id="settings-gate" class="hidden saas-surface p-5 text-sm">{{ __('ui.settings_admins_only') }}</p>

            <div id="settings-content" class="hidden space-y-5">
                <section class="saas-surface p-5 space-y-4" aria-label="{{ __('ui.members_heading') }}">
                    <h2 class="text-sm font-semibold">{{ __('ui.members_heading') }}</h2>
                    <form id="invite-form" class="flex flex-wrap gap-2">
                        <input id="invite-email" type="email" required dir="ltr" placeholder="{{ __('ui.email') }}" aria-label="{{ __('ui.email') }}" class="input input-bordered input-sm h-9 flex-1 bg-base-100">
                        <select id="invite-role" aria-label="{{ __('ui.role') }}" class="select select-bordered select-sm h-9 bg-base-100"></select>
                        <button type="submit" class="btn btn-primary btn-sm h-9">{{ __('ui.invite') }}</button>
                    </form>
                    <p id="invite-link" dir="ltr" class="hidden text-xs break-all select-all rounded-lg border saas-border p-2"></p>
                    <ul id="invites-list" class="space-y-1 text-xs"></ul>
                    <ul id="members-list" class="space-y-2 text-sm"></ul>
                </section>

                <section class="saas-surface p-5 space-y-4" aria-label="{{ __('ui.teams_heading') }}">
                    <h2 class="text-sm font-semibold">{{ __('ui.teams_heading') }}</h2>
                    <form id="team-form" class="flex gap-2">
                        <input id="team-name" type="text" required minlength="2" maxlength="100" dir="auto" placeholder="{{ __('ui.team_name') }}" aria-label="{{ __('ui.team_name') }}" class="input input-bordered input-sm h-9 flex-1 bg-base-100">
                        <button type="submit" class="btn btn-primary btn-sm h-9">{{ __('ui.add_team') }}</button>
                    </form>
                    <ul id="teams-list" class="space-y-3"></ul>
                </section>

                @include('partials.settings-integrations')

                @include('partials.settings-fields-scim')
                @include('partials.settings-ai-automation')
                @include('partials.settings-automation')

                <section class="saas-surface p-5 space-y-3" aria-label="SSO">
                    <h2 class="text-sm font-semibold">{{ __('ui.sso_heading') }}</h2>
                    <p class="text-xs text-base-content/60">{{ __('ui.sso_hint') }}</p>
                    <p id="sso-urls" dir="ltr" class="text-xs break-all select-all whitespace-pre-wrap"></p>
                    <form id="sso-settings-form" class="space-y-2">
                        <input name="issuer" type="url" required dir="ltr" placeholder="https://accounts.google.com" aria-label="Issuer" class="input input-bordered input-sm w-full bg-base-100">
                        <input name="client_id" required dir="ltr" autocomplete="off" placeholder="Client ID" aria-label="Client ID" class="input input-bordered input-sm w-full bg-base-100">
                        <input name="client_secret" type="password" required dir="ltr" autocomplete="off" placeholder="Client secret" aria-label="Client secret" class="input input-bordered input-sm w-full bg-base-100">
                        <div class="flex gap-2 justify-end">
                            <button type="button" id="sso-remove" class="btn btn-ghost btn-xs text-error">{{ __('ui.disconnect') }}</button>
                            <button type="submit" class="btn btn-primary btn-xs">{{ __('ui.connect') }}</button>
                        </div>
                    </form>
                </section>

                <section class="saas-surface p-5 space-y-3" aria-label="{{ __('ui.roles_heading') }}">
                    <h2 class="text-sm font-semibold">{{ __('ui.roles_heading') }}</h2>
                    <p class="text-xs text-base-content/60">{{ __('ui.roles_hint') }}</p>
                    <form id="role-form" class="space-y-2">
                        <input id="role-name" required maxlength="60" dir="auto" placeholder="{{ __('ui.role_name') }}" aria-label="{{ __('ui.role_name') }}" class="input input-bordered input-sm w-full bg-base-100">
                        <div class="flex flex-wrap gap-3 text-xs">
                            @foreach (\App\Models\CustomRole::PERMISSIONS as $permission)
                                <label class="flex items-center gap-1.5"><input type="checkbox" name="permissions" value="{{ $permission }}" class="checkbox checkbox-xs"><span>{{ __('ui.permission_'.str_replace('.', '_', $permission)) }}</span></label>
                            @endforeach
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">{{ __('ui.add_role') }}</button>
                    </form>
                    <ul id="roles-list" class="space-y-1 text-xs"></ul>
                    <ul id="role-agents" class="space-y-2 text-xs"></ul>
                </section>

                <section class="saas-surface p-5 space-y-3" aria-label="{{ __('ui.ai_usage_heading') }}">
                    <h2 class="text-sm font-semibold">{{ __('ui.ai_usage_heading') }}</h2>
                    <p class="text-xs text-base-content/60">{{ __('ui.ai_usage_hint') }}</p>
                    <div class="overflow-x-auto">
                    <table class="table table-xs">
                        <thead><tr><th>{{ __('ui.ai_feature') }}</th><th>{{ __('ui.ai_calls') }}</th><th>{{ __('ui.ai_input') }}</th><th>{{ __('ui.ai_output') }}</th><th>USD</th></tr></thead>
                        <tbody id="ai-usage-rows"></tbody>
                    </table>
                    </div>
                </section>

                <section class="saas-surface p-5 space-y-4" aria-label="{{ __('ui.audit_heading') }}">
                    <h2 class="text-sm font-semibold">{{ __('ui.audit_heading') }}</h2>
                    <ul id="audit-list" class="space-y-3 text-xs"></ul>
                    <button type="button" id="audit-more" class="hidden btn btn-ghost btn-sm w-full">{{ __('ui.load_more') }}</button>
                </section>
            </div>
        </main>
    </div>
</div>
@endsection
