@extends('layouts.app')

@section('title', __('ui.landing_title'))
@section('page', 'landing')

@section('content')
<header class="sticky top-0 z-30 bg-base-200/85 backdrop-blur-md border-b saas-border">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between gap-4">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-semibold text-sm tracking-tight">
            <span class="w-7 h-7 rounded-lg bg-primary text-primary-content flex items-center justify-center">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 6h16"/>
                    <path d="M4 12h10"/>
                    <path d="M4 18h14"/>
                    <circle cx="19" cy="12" r="2" fill="currentColor" stroke="none"/>
                </svg>
            </span>
            <span>{{ __('ui.brand') }}</span>
        </a>

        <nav class="hidden md:flex items-center gap-6 text-sm text-base-content/70" aria-label="{{ __('ui.landing_page') }}">
            <a href="#features" class="hover:text-base-content transition-colors duration-150">{{ __('ui.nav_features') }}</a>
            <a href="#workflow" class="hover:text-base-content transition-colors duration-150">{{ __('ui.nav_workflow') }}</a>
            <a href="#access" class="hover:text-base-content transition-colors duration-150">{{ __('ui.nav_access') }}</a>
        </nav>

        <div class="flex items-center gap-1.5 sm:gap-2">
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
            <a href="{{ route('login') }}" class="btn btn-ghost btn-sm hidden sm:inline-flex">{{ __('ui.sign_in') }}</a>
            <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">{{ __('ui.open_dashboard') }}</a>
        </div>
    </div>
</header>

<main id="main-content">
    <section class="relative overflow-hidden saas-grid-bg border-b saas-border">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-16 pb-16 sm:pt-24 sm:pb-20">
            <div class="max-w-2xl mx-auto text-center">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-primary/10 text-primary border border-primary/20 mb-6">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>
                    </svg>
                    {{ __('ui.hero_badge') }}
                </span>

                <h1 class="text-4xl sm:text-5xl font-semibold tracking-tight leading-[1.2] text-base-content">
                    {{ __('ui.hero_heading') }}
                </h1>

                <p class="mt-5 text-base sm:text-lg text-base-content/65 leading-relaxed max-w-xl mx-auto">
                    {{ __('ui.hero_subheading') }}
                </p>

                <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                    <a href="{{ route('register') }}" class="btn btn-primary px-6 w-full sm:w-auto">
                        {{ __('ui.get_started') }}
                        <svg class="w-4 h-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"/>
                            <path d="M13 5l7 7-7 7"/>
                        </svg>
                    </a>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline border-base-content/20 hover:bg-base-300 hover:text-base-content hover:border-base-content/30 px-6 w-full sm:w-auto">
                        {{ __('ui.open_dashboard') }}
                    </a>
                </div>
            </div>

            <div class="mt-14 max-w-4xl mx-auto saas-surface overflow-hidden shadow-sm">
                <div class="h-10 px-4 border-b saas-border bg-base-200/70 flex items-center justify-between">
                    <div class="flex items-center gap-1.5" aria-hidden="true">
                        <span class="w-2.5 h-2.5 rounded-full bg-base-content/15"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-base-content/15"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-base-content/15"></span>
                    </div>
                    <span class="text-xs font-medium text-base-content/50">{{ __('ui.preview_title') }}</span>
                    <span class="text-xs text-base-content/40 tabular-nums">{{ __('ui.preview_live') }}</span>
                </div>

                <div class="grid md:grid-cols-5 divide-y md:divide-y-0 md:divide-x rtl:md:divide-x-reverse saas-border">
                    <div class="md:col-span-3 p-4 sm:p-5 space-y-2.5">
                        <div class="flex items-center justify-between text-xs text-base-content/50 px-2 pb-1">
                            <span>{{ __('ui.preview_queue') }}</span>
                            <span>{{ __('ui.preview_priority') }}</span>
                        </div>

                        <div class="p-3 rounded-lg bg-primary/5 border border-primary/20 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium truncate"><span class="ltr-isolate font-mono text-xs text-base-content/60">#1042</span> — {{ __('ui.preview_t1_title') }}</p>
                                <p class="text-xs text-base-content/60 mt-0.5">{{ __('ui.preview_t1_meta') }}</p>
                            </div>
                            <span class="priority-pill badge-priority-urgent"><span class="pill-dot"></span>{{ __('ui.priority_urgent') }}</span>
                        </div>

                        <div class="p-3 rounded-lg border saas-border flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium truncate"><span class="ltr-isolate font-mono text-xs text-base-content/60">#1041</span> — {{ __('ui.preview_t2_title') }}</p>
                                <p class="text-xs text-base-content/60 mt-0.5">{{ __('ui.preview_t2_meta') }}</p>
                            </div>
                            <span class="priority-pill badge-priority-high"><span class="pill-dot"></span>{{ __('ui.priority_high') }}</span>
                        </div>

                        <div class="p-3 rounded-lg border saas-border flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium truncate"><span class="ltr-isolate font-mono text-xs text-base-content/60">#1039</span> — {{ __('ui.preview_t3_title') }}</p>
                                <p class="text-xs text-base-content/60 mt-0.5">{{ __('ui.preview_t3_meta') }}</p>
                            </div>
                            <span class="priority-pill badge-priority-low"><span class="pill-dot"></span>{{ __('ui.priority_low') }}</span>
                        </div>
                    </div>

                    <div class="md:col-span-2 p-4 sm:p-5 space-y-3">
                        <div class="ai-card p-4 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>
                                    </svg>
                                    {{ __('ui.preview_ai_title') }}
                                </span>
                                <span class="text-[11px] font-medium text-base-content/50 whitespace-nowrap">{{ __('ui.preview_ai_match') }}</span>
                            </div>
                            <p class="text-xs text-base-content/75 leading-relaxed">
                                {{ __('ui.preview_ai_body') }}
                            </p>
                            <div class="pt-1">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-primary text-primary-content">
                                    {{ __('ui.preview_ai_cta') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="features" class="max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-20">
        <div class="max-w-xl">
            <h2 class="text-2xl sm:text-3xl font-semibold tracking-tight">{{ __('ui.features_heading') }}</h2>
            <p class="mt-2.5 text-sm sm:text-base text-base-content/65">
                {{ __('ui.features_subheading') }}
            </p>
        </div>

        <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <article class="saas-surface p-5 space-y-3 hover:border-primary/40">
                <span class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>
                    </svg>
                </span>
                <h3 class="text-sm font-semibold">{{ __('ui.feature_1_title') }}</h3>
                <p class="text-sm text-base-content/65 leading-relaxed">{{ __('ui.feature_1_desc') }}</p>
            </article>

            <article class="saas-surface p-5 space-y-3 hover:border-primary/40">
                <span class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="M20 20l-3.5-3.5"/>
                    </svg>
                </span>
                <h3 class="text-sm font-semibold">{{ __('ui.feature_2_title') }}</h3>
                <p class="text-sm text-base-content/65 leading-relaxed">{{ __('ui.feature_2_desc') }}</p>
            </article>

            <article class="saas-surface p-5 space-y-3 hover:border-primary/40">
                <span class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="4" y="11" width="16" height="10" rx="2"/>
                        <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                    </svg>
                </span>
                <h3 class="text-sm font-semibold">{{ __('ui.feature_3_title') }}</h3>
                <p class="text-sm text-base-content/65 leading-relaxed">{{ __('ui.feature_3_desc') }}</p>
            </article>

            <article class="saas-surface p-5 space-y-3 hover:border-primary/40">
                <span class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                </span>
                <h3 class="text-sm font-semibold">{{ __('ui.feature_4_title') }}</h3>
                <p class="text-sm text-base-content/65 leading-relaxed">{{ __('ui.feature_4_desc') }}</p>
            </article>
        </div>
    </section>

    <section id="workflow" class="border-y saas-border bg-base-100">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-20">
            <h2 class="text-2xl sm:text-3xl font-semibold tracking-tight">{{ __('ui.workflow_heading') }}</h2>

            <div class="mt-10 grid md:grid-cols-3 gap-6">
                <div class="space-y-2">
                    <span class="text-xs font-mono font-semibold text-primary ltr-isolate">01</span>
                    <h3 class="text-sm font-semibold">{{ __('ui.step_1_title') }}</h3>
                    <p class="text-sm text-base-content/65 leading-relaxed">{{ __('ui.step_1_desc') }}</p>
                </div>
                <div class="space-y-2">
                    <span class="text-xs font-mono font-semibold text-primary ltr-isolate">02</span>
                    <h3 class="text-sm font-semibold">{{ __('ui.step_2_title') }}</h3>
                    <p class="text-sm text-base-content/65 leading-relaxed">{{ __('ui.step_2_desc') }}</p>
                </div>
                <div class="space-y-2">
                    <span class="text-xs font-mono font-semibold text-primary ltr-isolate">03</span>
                    <h3 class="text-sm font-semibold">{{ __('ui.step_3_title') }}</h3>
                    <p class="text-sm text-base-content/65 leading-relaxed">{{ __('ui.step_3_desc') }}</p>
                </div>
            </div>
        </div>
    </section>

    <section id="access" class="max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-20">
        <div class="saas-surface p-6 sm:p-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div class="max-w-lg">
                <h2 class="text-xl sm:text-2xl font-semibold tracking-tight">{{ __('ui.access_heading') }}</h2>
                <p class="mt-2 text-sm text-base-content/65 leading-relaxed">{{ __('ui.access_desc') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm px-5">{{ __('ui.create_account') }}</a>
                <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">{{ __('ui.sign_in') }}</a>
            </div>
        </div>
    </section>
</main>

<footer class="border-t saas-border">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between text-xs text-base-content/55 gap-4">
        <span>{{ __('ui.footer_brand') }}</span>
        <span>{{ __('ui.footer_stack') }}</span>
    </div>
</footer>
@endsection
