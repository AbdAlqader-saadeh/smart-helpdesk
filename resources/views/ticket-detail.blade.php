@extends('layouts.app')

@section('title', __('ui.ticket_detail_title'))
@section('page', 'ticket-detail')
@section('body-attrs')data-ticket-id="{{ $ticketId }}"@endsection

@section('content')
<div class="min-h-screen flex bg-base-200">
    @include('partials.sidebar', ['activeNav' => 'dashboard'])

    <div class="flex-1 min-w-0 lg:ps-64 flex flex-col">
        <header class="sticky top-0 z-20 h-14 px-4 sm:px-6 bg-base-100/90 backdrop-blur-md border-b saas-border flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 min-w-0">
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
                <a href="{{ route('dashboard') }}" class="text-sm text-base-content/60 hover:text-base-content transition-colors duration-150 shrink-0">
                    {{ __('ui.tickets') }}
                </a>
                <span class="text-base-content/35" aria-hidden="true">/</span>
                <span id="breadcrumb-ticket-id" class="text-sm font-medium tabular-nums truncate ltr-isolate">#{{ $ticketId }}</span>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    id="summarize-ticket-btn"
                    class="hidden btn btn-outline btn-primary btn-sm"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>
                    </svg>
                    <span id="summarize-ticket-btn-label">{{ __('ui.summarize_btn') }}</span>
                </button>
                <button
                    type="button"
                    id="delete-ticket-btn"
                    class="hidden btn btn-ghost btn-sm text-error hover:bg-error/10"
                >
                    {{ __('ui.delete') }}
                </button>
            </div>
        </header>

        <main id="main-content" class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-6 space-y-6">
            <section id="detail-auth-gate" class="hidden saas-surface p-10 text-center max-w-md mx-auto mt-8 space-y-4">
                <h2 class="text-base font-semibold">{{ __('ui.detail_auth_title') }}</h2>
                <p class="text-sm text-base-content/60">{{ __('ui.detail_auth_desc') }}</p>
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm px-5">{{ __('ui.sign_in') }}</a>
            </section>

            <section id="detail-error-card" class="hidden saas-surface p-10 text-center max-w-md mx-auto mt-8 space-y-4">
                <span class="w-11 h-11 rounded-full bg-error/10 text-error flex items-center justify-center mx-auto">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 8v4M12 16h.01"/>
                    </svg>
                </span>
                <div class="space-y-1">
                    <h2 id="detail-error-title" class="text-base font-semibold">{{ __('ui.detail_error_title') }}</h2>
                    <p id="detail-error-message" class="text-sm text-base-content/60"></p>
                </div>
                <div class="flex items-center justify-center gap-2">
                    <a href="{{ route('dashboard') }}" class="btn btn-ghost btn-sm">{{ __('ui.back_to_tickets') }}</a>
                    <button type="button" id="detail-retry-btn" class="btn btn-primary btn-sm">{{ __('ui.retry') }}</button>
                </div>
            </section>

            <div id="detail-skeleton" class="grid lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-4">
                    <div class="saas-surface p-6 space-y-3">
                        <div class="skeleton h-6 w-2/3"></div>
                        <div class="flex gap-2">
                            <div class="skeleton h-5 w-20 rounded-full"></div>
                            <div class="skeleton h-5 w-16 rounded-full"></div>
                        </div>
                    </div>
                    <div class="saas-surface p-6 space-y-4">
                        <div class="skeleton h-4 w-32"></div>
                        <div class="skeleton h-4 w-full"></div>
                        <div class="skeleton h-4 w-5/6"></div>
                        <div class="skeleton h-4 w-2/3"></div>
                    </div>
                </div>
                <div class="space-y-4">
                    <div class="saas-surface p-5 space-y-3">
                        <div class="skeleton h-4 w-24"></div>
                        <div class="skeleton h-9 w-full"></div>
                        <div class="skeleton h-9 w-full"></div>
                    </div>
                </div>
            </div>

            <div id="detail-content" class="hidden grid lg:grid-cols-3 gap-6 items-start">
                <div class="lg:col-span-2 space-y-5 min-w-0">
                    @include('partials.ticket-notices')

                    <section class="saas-surface p-5 sm:p-6 space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="detail-id-label" class="text-xs font-mono text-base-content/50 tabular-nums ltr-isolate"></span>
                            <span id="detail-status-badge"></span>
                            <span id="detail-priority-badge"></span>
                            <span id="detail-sentiment-badge" class="hidden" aria-label="{{ __('ui.sentiment_label') }}"></span>
                            <span id="detail-category-badge" class="hidden px-2 py-0.5 rounded-full text-xs font-medium bg-base-300 text-base-content/75"></span>
                        </div>
                        <h1 id="detail-title" class="text-xl sm:text-2xl font-semibold tracking-tight break-words"></h1>
                        <p id="detail-meta" class="text-xs text-base-content/55"></p>
                    </section>

                    <section id="ai-summary-section" class="hidden ai-card p-5 sm:p-6 space-y-4" aria-label="{{ __('ui.summary_heading') }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg bg-primary/15 text-primary flex items-center justify-center">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>
                                    </svg>
                                </span>
                                <div>
                                    <h2 class="text-sm font-semibold">{{ __('ui.summary_heading') }}</h2>
                                    <p class="text-[11px] text-base-content/60">{{ __('ui.summary_subheading') }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span id="ai-summary-badge" class="hidden px-2 py-0.5 rounded-full text-[11px] font-medium bg-primary/10 text-primary border border-primary/20"></span>
                                <span id="ai-summary-meta" class="hidden text-[11px] text-base-content/55 tabular-nums"></span>
                            </div>
                        </div>

                        <div id="ai-summary-loading" class="hidden space-y-3" aria-busy="true">
                            <div class="skeleton h-4 w-24"></div>
                            <div class="skeleton h-10 w-full"></div>
                            <div class="skeleton h-4 w-28"></div>
                            <div class="skeleton h-10 w-full"></div>
                            <div class="skeleton h-4 w-24"></div>
                            <div class="skeleton h-10 w-5/6"></div>
                        </div>

                        <div id="ai-summary-error" role="alert" class="hidden rounded-lg border border-error/30 bg-error/10 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-error">
                            <span id="ai-summary-error-text"></span>
                            <button type="button" id="ai-summary-retry-btn" class="btn btn-ghost btn-xs text-error">{{ __('ui.retry') }}</button>
                        </div>

                        <dl id="ai-summary-body" class="hidden grid sm:grid-cols-3 gap-3">
                            <div class="rounded-lg border saas-border bg-base-100/80 p-3.5 space-y-1">
                                <dt class="text-[11px] font-medium uppercase tracking-wider text-base-content/55">{{ __('ui.summary_problem') }}</dt>
                                <dd id="ai-summary-problem" dir="auto" class="text-sm leading-relaxed text-base-content/90 break-words"></dd>
                            </div>
                            <div class="rounded-lg border saas-border bg-base-100/80 p-3.5 space-y-1">
                                <dt class="text-[11px] font-medium uppercase tracking-wider text-base-content/55">{{ __('ui.summary_what_was_tried') }}</dt>
                                <dd id="ai-summary-tried" dir="auto" class="text-sm leading-relaxed text-base-content/90 break-words"></dd>
                            </div>
                            <div class="rounded-lg border saas-border bg-base-100/80 p-3.5 space-y-1">
                                <dt class="text-[11px] font-medium uppercase tracking-wider text-base-content/55">{{ __('ui.summary_next_step') }}</dt>
                                <dd id="ai-summary-next" dir="auto" class="text-sm leading-relaxed text-base-content/90 break-words"></dd>
                            </div>
                        </dl>
                    </section>

                    <section class="saas-surface p-5 sm:p-6 space-y-5" aria-label="{{ __('ui.timeline_heading') }}">
                        <h2 class="text-xs font-medium uppercase tracking-wider text-base-content/55">{{ __('ui.timeline_heading') }}</h2>
                        <ol id="detail-timeline" class="relative space-y-6"></ol>
                        <div id="replies-loading" class="hidden space-y-2.5 ps-9">
                            <div class="skeleton h-4 w-32"></div>
                            <div class="skeleton h-10 w-full"></div>
                        </div>
                        <div id="replies-error" class="hidden ps-9 flex flex-wrap items-center gap-2 text-xs text-error">
                            <span id="replies-error-text"></span>
                            <button type="button" id="replies-retry-btn" class="btn btn-ghost btn-xs text-error">{{ __('ui.retry') }}</button>
                        </div>
                        <div id="replies-pagination" class="hidden flex items-center justify-between gap-2 pt-2 border-t saas-border text-xs">
                            <button type="button" id="replies-prev-btn" class="btn btn-ghost btn-xs">{{ __('ui.previous') }}</button>
                            <span id="replies-page-info" class="text-base-content/60 tabular-nums"></span>
                            <button type="button" id="replies-next-btn" class="btn btn-ghost btn-xs">{{ __('ui.next') }}</button>
                        </div>
                    </section>

                    <section id="ai-suggestion-section" class="hidden ai-card p-5 sm:p-6 space-y-4" aria-label="{{ __('ui.ai_card_heading') }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg bg-primary/15 text-primary flex items-center justify-center">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>
                                    </svg>
                                </span>
                                <div>
                                    <h2 class="text-sm font-semibold">{{ __('ui.ai_card_heading') }}</h2>
                                    <p class="text-[11px] text-base-content/60">{{ __('ui.ai_card_subheading') }}</p>
                                </div>
                            </div>

                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-primary/10 text-primary border border-primary/20">
                                {{ __('ui.ai_draft_badge') }}
                            </span>
                        </div>

                        <p id="ai-suggestion-text" dir="auto" class="text-sm leading-relaxed text-base-content/85 whitespace-pre-wrap break-words"></p>

                        <p id="ai-suggestion-pending" class="hidden text-sm text-base-content/60">
                            {{ __('ui.ai_pending') }}
                        </p>

                        <div id="ai-suggestion-actions" class="flex flex-wrap items-center gap-2 pt-1">
                            <button type="button" id="use-suggestion-btn" class="btn btn-primary btn-sm">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>
                                </svg>
                                {{ __('ui.use_suggested_reply') }}
                            </button>
                            <button type="button" id="copy-suggestion-btn" class="btn btn-ghost btn-sm">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="9" y="9" width="11" height="11" rx="2"/>
                                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                                </svg>
                                {{ __('ui.copy') }}
                            </button>
                        </div>
                    </section>

                    <section id="agent-section" class="hidden ai-card p-5 sm:p-6 space-y-4" aria-label="{{ __('ui.agent_heading') }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-semibold">{{ __('ui.agent_heading') }}</h2>
                                <p class="text-[11px] text-base-content/60">{{ __('ui.agent_subheading') }}</p>
                            </div>
                            <button type="button" id="agent-run-btn" class="btn btn-primary btn-sm">{{ __('ui.agent_run') }}</button>
                        </div>
                        <p id="agent-summary" dir="auto" class="hidden text-sm whitespace-pre-wrap break-words"></p>
                        <ul id="agent-actions" class="space-y-3"></ul>
                    </section>

                    <section id="reply-composer-section" class="saas-surface p-5 sm:p-6 space-y-3" aria-label="{{ __('ui.composer_heading') }}">
                        <div class="flex items-center justify-between gap-2">
                            <label for="reply-draft-input" class="text-xs font-medium uppercase tracking-wider text-base-content/55">{{ __('ui.composer_heading') }}</label>
                            <span class="text-[11px] text-base-content/50">{{ __('ui.composer_note') }}</span>
                        </div>
                        @include('partials.canned-responses')
                        <div id="reply-error" role="alert" class="hidden rounded-lg border border-error/30 bg-error/10 px-3 py-2 text-xs text-error"></div>
                        <form id="reply-form" novalidate class="space-y-3">
                            <textarea
                                id="reply-draft-input"
                                data-voice
                                name="body"
                                rows="4"
                                maxlength="4000"
                                required
                                dir="auto"
                                placeholder="{{ __('ui.composer_placeholder') }}"
                                class="textarea textarea-bordered w-full text-sm bg-base-100"
                            ></textarea>
                            <label id="internal-note-row" class="hidden flex items-center gap-2 text-xs">
                                <input id="internal-note" type="checkbox" class="checkbox checkbox-xs">
                                <span>{{ __('ui.internal_note_label') }}</span>
                            </label>
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <button type="button" id="clear-draft-btn" class="btn btn-ghost btn-sm">{{ __('ui.clear') }}</button>
                                <button type="button" id="copy-draft-btn" class="btn btn-ghost btn-sm">{{ __('ui.copy_draft') }}</button>
                                <button type="submit" id="send-reply-btn" class="btn btn-primary btn-sm">{{ __('ui.send_reply') }}</button>
                            </div>
                        </form>
                    </section>
                </div>

                <div class="space-y-5 min-w-0">
                    <section class="saas-surface p-5 space-y-4" aria-label="{{ __('ui.properties_heading') }}">
                        <h2 class="text-xs font-medium uppercase tracking-wider text-base-content/55">{{ __('ui.properties_heading') }}</h2>

                        <div id="update-ticket-error" role="alert" class="hidden rounded-lg border border-error/30 bg-error/10 px-3 py-2 text-xs text-error"></div>

                        <form id="update-ticket-form" novalidate class="space-y-3.5">
                            <div id="edit-title-group" class="hidden space-y-1">
                                <label for="edit-title" class="block text-xs font-medium text-base-content/75">{{ __('ui.field_title') }}</label>
                                <input id="edit-title" name="title" type="text" dir="auto" class="input input-bordered input-sm h-9 w-full bg-base-100">
                                <p data-edit-error="title" class="hidden text-xs text-error"></p>
                            </div>

                            <div id="edit-description-group" class="hidden space-y-1">
                                <label for="edit-description" class="block text-xs font-medium text-base-content/75">{{ __('ui.field_description') }}</label>
                                <textarea id="edit-description" name="description" rows="4" dir="auto" class="textarea textarea-bordered w-full text-sm bg-base-100"></textarea>
                                <p data-edit-error="description" class="hidden text-xs text-error"></p>
                            </div>

                            <div id="edit-category-group" class="hidden space-y-1">
                                <label for="edit-category" class="block text-xs font-medium text-base-content/75">{{ __('ui.field_category') }}</label>
                                <select id="edit-category" name="category" class="select select-bordered select-sm h-9 w-full bg-base-100">
                                    @include('partials.category-options')
                                </select>
                                <p data-edit-error="category" class="hidden text-xs text-error"></p>
                            </div>

                            <div id="edit-status-group" class="hidden space-y-1">
                                <label for="edit-status" class="block text-xs font-medium text-base-content/75">{{ __('ui.field_status') }}</label>
                                <select id="edit-status" name="status" class="select select-bordered select-sm h-9 w-full bg-base-100">
                                    <option value="open">{{ __('ui.status_open') }}</option>
                                    <option value="in_progress">{{ __('ui.status_in_progress') }}</option>
                                    <option value="resolved">{{ __('ui.status_resolved') }}</option>
                                    <option value="closed">{{ __('ui.status_closed') }}</option>
                                </select>
                                <p data-edit-error="status" class="hidden text-xs text-error"></p>
                            </div>

                            <div id="edit-priority-group" class="hidden space-y-1">
                                <label for="edit-priority" class="block text-xs font-medium text-base-content/75">{{ __('ui.field_priority') }}</label>
                                <select id="edit-priority" name="priority" class="select select-bordered select-sm h-9 w-full bg-base-100">
                                    <option value="low">{{ __('ui.priority_low') }}</option>
                                    <option value="medium">{{ __('ui.priority_medium') }}</option>
                                    <option value="high">{{ __('ui.priority_high') }}</option>
                                    <option value="urgent">{{ __('ui.priority_urgent') }}</option>
                                </select>
                                <p data-edit-error="priority" class="hidden text-xs text-error"></p>
                            </div>

                            <div id="edit-suggested-group" class="hidden space-y-1">
                                <label for="edit-suggested-reply" class="block text-xs font-medium text-base-content/75">{{ __('ui.field_suggested_reply') }}</label>
                                <textarea id="edit-suggested-reply" name="suggested_reply" rows="3" dir="auto" class="textarea textarea-bordered w-full text-sm bg-base-100"></textarea>
                                <p data-edit-error="suggested_reply" class="hidden text-xs text-error"></p>
                            </div>

                            <button type="submit" id="save-ticket-btn" class="btn btn-primary btn-sm w-full h-9">
                                {{ __('ui.save_changes') }}
                            </button>
                        </form>
                    </section>

                    @include('partials.ticket-tools')

                    @include('partials.ticket-automation')
                    @include('partials.ticket-extras')

                    <section id="similar-tickets-section" class="hidden saas-surface p-5 space-y-3" aria-label="{{ __('ui.similar_heading') }}">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-xs font-medium uppercase tracking-wider text-base-content/55">{{ __('ui.similar_heading') }}</h2>
                            <span class="text-[11px] text-base-content/45">{{ __('ui.similar_top') }}</span>
                        </div>

                        <div id="similar-loading" class="space-y-2.5">
                            <div class="skeleton h-14 w-full rounded-lg"></div>
                            <div class="skeleton h-14 w-full rounded-lg"></div>
                        </div>

                        <div id="similar-empty" class="hidden py-4 text-center text-xs text-base-content/60">
                            {{ __('ui.similar_empty') }}
                        </div>

                        <div id="similar-error" class="hidden text-xs text-error"></div>

                        <ul id="similar-list" class="hidden space-y-2"></ul>
                    </section>
                </div>
            </div>
        </main>
    </div>
</div>

<dialog id="delete-ticket-modal" class="modal" aria-labelledby="delete-ticket-title">
    <div class="modal-box bg-base-100 border saas-border max-w-sm p-6 space-y-4">
        <div class="space-y-1">
            <h2 id="delete-ticket-title" class="text-base font-semibold">{{ __('ui.delete_modal_title') }}</h2>
            <p class="text-sm text-base-content/65">{{ __('ui.delete_modal_desc') }}</p>
        </div>
        <div class="flex items-center justify-end gap-2">
            <button type="button" id="cancel-delete-btn" class="btn btn-ghost btn-sm">{{ __('ui.cancel') }}</button>
            <button type="button" id="confirm-delete-btn" class="btn btn-error btn-sm">{{ __('ui.delete_ticket_confirm') }}</button>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop">
        <button aria-label="{{ __('ui.close_modal') }}">{{ __('ui.close_modal') }}</button>
    </form>
</dialog>
<dialog id="delete-reply-modal" class="modal" aria-labelledby="delete-reply-title">
    <div class="modal-box bg-base-100 border saas-border max-w-sm p-6 space-y-4">
        <div class="space-y-1">
            <h2 id="delete-reply-title" class="text-base font-semibold">{{ __('ui.delete_reply_title') }}</h2>
            <p class="text-sm text-base-content/65">{{ __('ui.delete_reply_desc') }}</p>
        </div>
        <div class="flex items-center justify-end gap-2">
            <button type="button" id="cancel-delete-reply-btn" class="btn btn-ghost btn-sm">{{ __('ui.cancel') }}</button>
            <button type="button" id="confirm-delete-reply-btn" class="btn btn-error btn-sm">{{ __('ui.delete_reply_confirm') }}</button>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop">
        <button aria-label="{{ __('ui.close_modal') }}">{{ __('ui.close_modal') }}</button>
    </form>
</dialog>
@endsection
