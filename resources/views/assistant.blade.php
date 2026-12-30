@extends('layouts.app')

@section('title', __('ui.assistant_title'))
@section('page', 'assistant')

@section('content')
<div class="min-h-screen flex bg-base-200">
    @include('partials.sidebar', ['activeNav' => 'assistant'])

    <div class="flex-1 min-w-0 lg:ps-64 flex flex-col">
        <header class="sticky top-0 z-20 h-14 px-4 sm:px-6 bg-base-100/90 backdrop-blur-md border-b saas-border flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    id="sidebar-open-btn"
                    class="btn btn-ghost btn-sm btn-square lg:hidden"
                    aria-label="{{ __('ui.open_menu') }}"
                    aria-controls="app-sidebar"
                    aria-expanded="false"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h1 class="text-sm font-semibold tracking-tight truncate">{{ __('ui.help_assistant') }}</h1>
            </div>

            <div class="flex items-center gap-1">
                <button type="button" id="assistant-new-chat" class="btn btn-ghost btn-sm text-xs">{{ __('ui.assistant_new_chat') }}</button>
                <a href="{{ route('dashboard') }}" class="btn btn-ghost btn-sm text-xs">
                    {{ __('ui.tickets') }}
                </a>
            </div>
        </header>

        <main id="main-content" class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 py-6 flex flex-col gap-5">
            <section id="assistant-auth-gate" class="hidden saas-surface p-10 text-center max-w-md mx-auto mt-8 space-y-4">
                <span class="w-11 h-11 rounded-full bg-primary/10 text-primary flex items-center justify-center mx-auto">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="4" y="11" width="16" height="10" rx="2"/>
                        <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                    </svg>
                </span>
                <div class="space-y-1">
                    <h2 class="text-base font-semibold">{{ __('ui.assistant_auth_title') }}</h2>
                    <p class="text-sm text-base-content/60">{{ __('ui.assistant_auth_desc') }}</p>
                </div>
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm px-5">{{ __('ui.sign_in') }}</a>
            </section>

            <div id="assistant-content" class="hidden flex-1 flex flex-col gap-5 min-h-0">
                <section class="saas-surface p-5 sm:p-6 space-y-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-primary/15 text-primary flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-base font-semibold tracking-tight">{{ __('ui.assistant_heading') }}</h2>
                            <p class="text-xs text-base-content/60">{{ __('ui.assistant_subheading') }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-2">
                        @foreach ([
                            __('ui.assistant_starter_1'),
                            __('ui.assistant_starter_2'),
                            __('ui.assistant_starter_3'),
                            __('ui.assistant_starter_4'),
                        ] as $starter)
                            <button
                                type="button"
                                data-starter-question="{{ $starter }}"
                                class="px-3 py-1.5 rounded-full text-xs font-medium bg-base-200 border saas-border hover:border-primary/45 hover:bg-primary/5 transition-colors duration-150"
                            >
                                {{ $starter }}
                            </button>
                        @endforeach
                    </div>
                </section>

                <section class="saas-surface flex-1 flex flex-col overflow-hidden min-h-[340px]">
                    <div id="assistant-messages" class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4">
                        <div id="assistant-empty" class="h-full flex flex-col items-center justify-center text-center py-10 space-y-2">
                            <span class="w-10 h-10 rounded-full bg-primary/10 text-primary flex items-center justify-center">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>
                                </svg>
                            </span>
                            <p class="text-sm text-base-content/65 max-w-md">{{ __('ui.assistant_welcome') }}</p>
                        </div>
                    </div>

                    <form id="assistant-form" novalidate class="p-3.5 sm:p-4 border-t saas-border bg-base-200/50 space-y-2">
                        <div id="assistant-error" role="alert" class="hidden text-xs text-error"></div>
                        <div class="flex items-end gap-2">
                            <label for="assistant-question-input" class="sr-only">{{ __('ui.assistant_placeholder') }}</label>
                            <textarea
                                id="assistant-question-input"
                                data-voice
                                name="question"
                                rows="2"
                                dir="auto"
                                required
                                maxlength="1000"
                                placeholder="{{ __('ui.assistant_placeholder') }}"
                                class="textarea textarea-bordered w-full text-sm bg-base-100 leading-relaxed resize-none"
                            ></textarea>
                            <button type="submit" id="assistant-send-btn" class="btn btn-primary btn-sm h-10 px-5 shrink-0">
                                {{ __('ui.assistant_send') }}
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </main>
    </div>
</div>
@endsection
