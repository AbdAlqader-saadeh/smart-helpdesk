<div id="sidebar-backdrop" class="fixed inset-0 z-30 bg-black/40 backdrop-blur-[1px] hidden lg:hidden" aria-hidden="true"></div>

<aside
    id="app-sidebar"
    aria-label="{{ __('ui.workspace') }}"
    class="fixed inset-y-0 start-0 z-40 w-64 bg-base-100 border-e saas-border flex flex-col ltr:-translate-x-full rtl:translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out"
>
    <div class="h-14 px-4 flex items-center justify-between border-b saas-border shrink-0">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-semibold tracking-tight text-sm">
            <span class="w-7 h-7 rounded-lg bg-primary text-primary-content flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 6h16"/>
                    <path d="M4 12h10"/>
                    <path d="M4 18h14"/>
                    <circle cx="19" cy="12" r="2" fill="currentColor" stroke="none"/>
                </svg>
            </span>
            <span>{{ __('ui.brand') }}</span>
        </a>

        <button
            type="button"
            id="sidebar-close-btn"
            class="btn btn-ghost btn-xs btn-square lg:hidden"
            aria-label="{{ __('ui.close_menu') }}"
        >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 6L6 18"/>
                <path d="M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
        <div class="space-y-1">
            <p class="px-2.5 pb-1 text-[11px] font-medium uppercase tracking-wider text-base-content/50">{{ __('ui.workspace') }}</p>

            <a
                href="{{ route('dashboard') }}"
                @if (($activeNav ?? '') === 'dashboard') aria-current="page" @endif
                class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-sm font-medium transition-colors duration-150 {{ ($activeNav ?? '') === 'dashboard' ? 'bg-primary/10 text-primary' : 'text-base-content/75 hover:bg-base-300 hover:text-base-content' }}"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 12h-6l-2 3h-4l-2-3H2"/>
                    <path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>
                </svg>
                <span>{{ __('ui.tickets') }}</span>
            </a>

            <a
                href="{{ route('dashboard') }}#stats"
                class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-sm font-medium text-base-content/75 hover:bg-base-300 hover:text-base-content transition-colors duration-150"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 3v18h18"/>
                    <path d="M18 17V9"/>
                    <path d="M13 17V5"/>
                    <path d="M8 17v-3"/>
                </svg>
                <span>{{ __('ui.overview') }}</span>
            </a>

            <a
                href="{{ route('assistant') }}"
                @if (($activeNav ?? '') === 'assistant') aria-current="page" @endif
                class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-sm font-medium transition-colors duration-150 {{ ($activeNav ?? '') === 'assistant' ? 'bg-primary/10 text-primary' : 'text-base-content/75 hover:bg-base-300 hover:text-base-content' }}"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>
                </svg>
                <span>{{ __('ui.help_assistant') }}</span>
            </a>

            <a
                id="sidebar-kb-link"
                href="{{ route('knowledge-base') }}"
                @if (($activeNav ?? '') === 'knowledge-base') aria-current="page" @endif
                class="hidden flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-sm font-medium transition-colors duration-150 {{ ($activeNav ?? '') === 'knowledge-base' ? 'bg-primary/10 text-primary' : 'text-base-content/75 hover:bg-base-300 hover:text-base-content' }}"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                </svg>
                <span>{{ __('ui.knowledge_base') }}</span>
            </a>

            <a id="sidebar-analytics-link" href="{{ route('analytics') }}" @if (($activeNav ?? '') === 'analytics') aria-current="page" @endif
                class="hidden flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-sm font-medium transition-colors duration-150 {{ ($activeNav ?? '') === 'analytics' ? 'bg-primary/10 text-primary' : 'text-base-content/75 hover:bg-base-300 hover:text-base-content' }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                <span>{{ __('ui.analytics_heading') }}</span>
            </a>

            <a
                id="sidebar-settings-link"
                href="{{ route('settings') }}"
                @if (($activeNav ?? '') === 'settings') aria-current="page" @endif
                class="hidden flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-sm font-medium transition-colors duration-150 {{ ($activeNav ?? '') === 'settings' ? 'bg-primary/10 text-primary' : 'text-base-content/75 hover:bg-base-300 hover:text-base-content' }}"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
                <span>{{ __('ui.settings_heading') }}</span>
            </a>

            <a
                id="sidebar-security-link"
                href="{{ route('security') }}"
                @if (($activeNav ?? '') === 'security') aria-current="page" @endif
                class="hidden flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-sm font-medium transition-colors duration-150 {{ ($activeNav ?? '') === 'security' ? 'bg-primary/10 text-primary' : 'text-base-content/75 hover:bg-base-300 hover:text-base-content' }}"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="4" y="11" width="16" height="10" rx="2"/>
                    <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                </svg>
                <span>{{ __('ui.security_heading') }}</span>
            </a>

            <button
                type="button"
                id="sidebar-signup-link"
                class="hidden w-full flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-sm font-medium text-base-content/75 hover:bg-base-300 hover:text-base-content transition-colors duration-150"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.5 1.5"/>
                    <path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.5-1.5"/>
                </svg>
                <span>{{ __('ui.copy_signup_link') }}</span>
            </button>

            <a
                href="{{ route('home') }}"
                class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-sm font-medium text-base-content/75 hover:bg-base-300 hover:text-base-content transition-colors duration-150"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 10.5L12 3l9 7.5"/>
                    <path d="M5 9.5V21h14V9.5"/>
                </svg>
                <span>{{ __('ui.landing_page') }}</span>
            </a>
        </div>

        <div class="space-y-1">
            <p class="px-2.5 pb-1 text-[11px] font-medium uppercase tracking-wider text-base-content/50">{{ __('ui.shortcuts') }}</p>
            <div class="px-2.5 py-1.5 flex items-center justify-between text-xs text-base-content/60">
                <span>{{ __('ui.search_tickets') }}</span>
                <kbd class="kbd kbd-xs font-mono ltr-isolate">/</kbd>
            </div>
            <div class="px-2.5 py-1.5 flex items-center justify-between text-xs text-base-content/60">
                <span>{{ __('ui.close_modal_shortcut') }}</span>
                <kbd class="kbd kbd-xs font-mono ltr-isolate">Esc</kbd>
            </div>
        </div>
    </nav>

    <div class="p-3 border-t saas-border space-y-1.5 shrink-0">
        <button
            type="button"
            data-locale-toggle
            data-next-locale="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}"
            aria-label="{{ __('ui.switch_language_aria') }}"
            class="w-full flex items-center justify-between px-2.5 py-2 rounded-lg text-sm text-base-content/75 hover:bg-base-300 hover:text-base-content transition-colors duration-150"
        >
            <span class="flex items-center gap-2.5">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M3 12h18"/>
                    <path d="M12 3a15 15 0 0 1 0 18"/>
                    <path d="M12 3a15 15 0 0 0 0 18"/>
                </svg>
                <span>{{ __('ui.switch_language') }}</span>
            </span>
        </button>

        <button
            type="button"
            data-theme-toggle
            aria-pressed="false"
            class="w-full flex items-center justify-between px-2.5 py-2 rounded-lg text-sm text-base-content/75 hover:bg-base-300 hover:text-base-content transition-colors duration-150"
        >
            <span class="flex items-center gap-2.5">
                <svg data-theme-icon="sun" class="w-4 h-4 hidden shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"/>
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
                </svg>
                <svg data-theme-icon="moon" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/>
                </svg>
                <span data-theme-label>{{ __('ui.dark_mode') }}</span>
            </span>
        </button>

        <div id="sidebar-user-card" class="hidden px-2.5 py-2 rounded-lg bg-base-200 border saas-border">
            <div class="flex items-center gap-2.5 min-w-0">
                <span id="sidebar-user-initials" class="w-7 h-7 rounded-full bg-primary/15 text-primary text-xs font-semibold flex items-center justify-center shrink-0"></span>
                <div class="min-w-0 flex-1">
                    <p id="sidebar-user-name" class="text-xs font-medium truncate"></p>
                    <p id="sidebar-user-role" class="text-[11px] text-base-content/60 truncate"></p>
                </div>
            </div>
            <button
                type="button"
                id="sidebar-logout-btn"
                class="mt-2 w-full btn btn-ghost btn-xs justify-start text-base-content/70 hover:text-error"
            >
                <svg class="w-3.5 h-3.5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <path d="M16 17l5-5-5-5"/>
                    <path d="M21 12H9"/>
                </svg>
                <span>{{ __('ui.sign_out') }}</span>
            </button>
        </div>

        <a id="sidebar-signin-link" href="{{ route('login') }}" class="w-full btn btn-primary btn-sm">
            {{ __('ui.sign_in') }}
        </a>
    </div>
</aside>
