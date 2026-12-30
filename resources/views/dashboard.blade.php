@extends('layouts.app')

@section('title', __('ui.dashboard_title'))
@section('page', 'dashboard')

@section('content')
<div class="min-h-screen flex bg-base-200">
    @include('partials.sidebar', ['activeNav' => 'dashboard'])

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
                <h1 class="text-sm font-semibold tracking-tight truncate">{{ __('ui.tickets') }}</h1>
                <span id="header-ticket-count" class="hidden px-2 py-0.5 rounded-full text-[11px] font-medium bg-base-300 text-base-content/70 tabular-nums ltr-isolate"></span>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    id="refresh-tickets-btn"
                    class="btn btn-ghost btn-sm btn-square"
                    aria-label="{{ __('ui.refresh_tickets') }}"
                    title="{{ __('ui.refresh_tickets') }}"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-2.64-6.36"/>
                        <path d="M21 3v6h-6"/>
                    </svg>
                </button>

                <button
                    type="button"
                    id="new-ticket-btn"
                    class="hidden btn btn-primary btn-sm"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                    <span>{{ __('ui.new_ticket') }}</span>
                </button>
            </div>
        </header>

        <main id="main-content" class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-6 space-y-6">
            <section id="auth-gate" class="hidden saas-surface p-10 text-center max-w-md mx-auto mt-8 space-y-4">
                <span class="w-11 h-11 rounded-full bg-primary/10 text-primary flex items-center justify-center mx-auto">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="4" y="11" width="16" height="10" rx="2"/>
                        <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                    </svg>
                </span>
                <div class="space-y-1">
                    <h2 class="text-base font-semibold">{{ __('ui.auth_gate_title') }}</h2>
                    <p class="text-sm text-base-content/60">{{ __('ui.auth_gate_desc') }}</p>
                </div>
                <div class="flex items-center justify-center gap-2 pt-1">
                    <a href="{{ route('login') }}" class="btn btn-primary btn-sm px-5">{{ __('ui.sign_in') }}</a>
                    <a href="{{ route('register') }}" class="btn btn-ghost btn-sm">{{ __('ui.create_account') }}</a>
                </div>
            </section>

            <div id="dashboard-content" class="space-y-6">
                <div id="dashboard-error" role="alert" class="hidden saas-surface border-error/30 bg-error/10 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-start gap-2.5 text-sm text-error">
                        <svg class="w-4 h-4 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 8v4M12 16h.01"/>
                        </svg>
                        <span id="dashboard-error-text">{{ __('ui.unable_to_load_tickets') }}</span>
                    </div>
                    <button type="button" id="dashboard-retry-btn" class="btn btn-sm btn-outline border-error/40 text-error hover:bg-error hover:text-error-content">
                        {{ __('ui.retry') }}
                    </button>
                </div>

                <section id="stats" aria-label="{{ __('ui.stats_aria') }}" class="space-y-4">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xs font-medium uppercase tracking-wider text-base-content/55">{{ __('ui.by_status') }}</h2>
                            <span id="stats-scope-note" class="text-[11px] text-base-content/45"></span>
                        </div>
                        <div id="stats-status-grid" class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                            @for ($i = 0; $i < 4; $i++)
                                <div class="saas-surface p-4 space-y-2.5">
                                    <div class="skeleton h-3 w-20"></div>
                                    <div class="skeleton h-7 w-12"></div>
                                </div>
                            @endfor
                        </div>
                    </div>

                    <div class="space-y-2">
                        <h2 class="text-xs font-medium uppercase tracking-wider text-base-content/55">{{ __('ui.by_priority') }}</h2>
                        <div id="stats-priority-grid" class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                            @for ($i = 0; $i < 4; $i++)
                                <div class="saas-surface p-4 space-y-2.5">
                                    <div class="skeleton h-3 w-16"></div>
                                    <div class="skeleton h-7 w-12"></div>
                                </div>
                            @endfor
                        </div>
                    </div>
                </section>

                <section class="saas-surface overflow-hidden" aria-label="{{ __('ui.tickets_list_aria') }}">
                    <div class="p-3.5 sm:p-4 border-b saas-border flex flex-col md:flex-row md:items-center gap-3">
                        <label class="relative flex-1 min-w-0">
                            <span class="sr-only">{{ __('ui.search_tickets') }}</span>
                            <svg class="w-4 h-4 text-base-content/45 absolute start-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"/>
                                <path d="M20 20l-3.5-3.5"/>
                            </svg>
                            <input
                                type="search"
                                id="ticket-search"
                                placeholder="{{ __('ui.search_placeholder') }}"
                                class="input input-bordered input-sm h-9 w-full ps-9 pe-10 bg-base-100"
                            >
                            <kbd class="kbd kbd-xs font-mono ltr-isolate absolute end-2.5 top-1/2 -translate-y-1/2 text-base-content/45 pointer-events-none">/</kbd>
                        </label>

                        <div class="flex flex-wrap items-center gap-2">
                            <select id="filter-assignee" aria-label="{{ __('ui.filter_by_assignee') }}" class="hidden select select-bordered select-sm h-9 bg-base-100">
                                <option value="">{{ __('ui.all_assignees') }}</option>
                                <option value="me">{{ __('ui.assigned_to_me') }}</option>
                                <option value="none">{{ __('ui.unassigned') }}</option>
                            </select>

                            <label class="sr-only" for="filter-status">{{ __('ui.filter_by_status') }}</label>
                            <select id="filter-status" class="select select-bordered select-sm h-9 bg-base-100">
                                <option value="">{{ __('ui.all_statuses') }}</option>
                                <option value="open">{{ __('ui.status_open') }}</option>
                                <option value="in_progress">{{ __('ui.status_in_progress') }}</option>
                                <option value="resolved">{{ __('ui.status_resolved') }}</option>
                                <option value="closed">{{ __('ui.status_closed') }}</option>
                            </select>

                            <label class="sr-only" for="filter-priority">{{ __('ui.filter_by_priority') }}</label>
                            <select id="filter-priority" class="select select-bordered select-sm h-9 bg-base-100">
                                <option value="">{{ __('ui.all_priorities') }}</option>
                                <option value="low">{{ __('ui.priority_low') }}</option>
                                <option value="medium">{{ __('ui.priority_medium') }}</option>
                                <option value="high">{{ __('ui.priority_high') }}</option>
                                <option value="urgent">{{ __('ui.priority_urgent') }}</option>
                            </select>

                            <select id="filter-tag" aria-label="{{ __('ui.filter_by_tag') }}" class="hidden select select-bordered select-sm h-9 bg-base-100">
                                <option value="">{{ __('ui.all_tags') }}</option>
                            </select>

                            <button type="button" id="clear-filters-btn" class="hidden btn btn-ghost btn-sm h-9 text-xs">
                                {{ __('ui.reset') }}
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-start border-collapse">
                            <thead>
                                <tr class="border-b saas-border bg-base-200/60 text-[11px] font-medium uppercase tracking-wider text-base-content/55">
                                    <th scope="col" class="py-2.5 px-4 w-20 text-start">{{ __('ui.col_id') }}</th>
                                    <th scope="col" class="py-2.5 px-4 text-start">{{ __('ui.col_ticket') }}</th>
                                    <th scope="col" class="py-2.5 px-4 hidden sm:table-cell w-32 text-start">{{ __('ui.col_category') }}</th>
                                    <th scope="col" class="py-2.5 px-4 w-32 text-start">{{ __('ui.col_status') }}</th>
                                    <th scope="col" class="py-2.5 px-4 w-28 text-start">{{ __('ui.col_priority') }}</th>
                                    <th scope="col" class="py-2.5 px-4 hidden md:table-cell w-36 text-end">{{ __('ui.col_updated') }}</th>
                                </tr>
                            </thead>
                            <tbody id="tickets-table-body" class="divide-y saas-border text-sm">
                                @for ($i = 0; $i < 5; $i++)
                                    <tr>
                                        <td class="py-3.5 px-4"><div class="skeleton h-4 w-10"></div></td>
                                        <td class="py-3.5 px-4 space-y-1.5">
                                            <div class="skeleton h-4 w-48 max-w-full"></div>
                                            <div class="skeleton h-3 w-72 max-w-full"></div>
                                        </td>
                                        <td class="py-3.5 px-4 hidden sm:table-cell"><div class="skeleton h-4 w-16"></div></td>
                                        <td class="py-3.5 px-4"><div class="skeleton h-5 w-20 rounded-full"></div></td>
                                        <td class="py-3.5 px-4"><div class="skeleton h-5 w-16 rounded-full"></div></td>
                                        <td class="py-3.5 px-4 hidden md:table-cell"><div class="skeleton h-4 w-20 ms-auto"></div></td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>

                    <div id="tickets-empty-state" class="hidden py-14 px-6 text-center space-y-3">
                        <span class="w-11 h-11 rounded-full bg-base-300 text-base-content/55 flex items-center justify-center mx-auto">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 12h-6l-2 3h-4l-2-3H2"/>
                                <path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>
                            </svg>
                        </span>
                        <div class="space-y-1">
                            <h3 id="empty-state-title" class="text-sm font-semibold">{{ __('ui.empty_title') }}</h3>
                            <p id="empty-state-description" class="text-sm text-base-content/60 max-w-sm mx-auto">
                                {{ __('ui.empty_desc') }}
                            </p>
                        </div>
                        <div class="pt-1 flex items-center justify-center gap-2">
                            <button type="button" id="empty-state-action" class="hidden btn btn-primary btn-sm">{{ __('ui.new_ticket') }}</button>
                            <button type="button" id="empty-state-reset" class="hidden btn btn-ghost btn-sm">{{ __('ui.clear_filters') }}</button>
                        </div>
                    </div>

                    <div id="tickets-footer" class="px-4 py-3 border-t saas-border bg-base-200/40 flex items-center justify-between text-xs text-base-content/60">
                        <span id="tickets-showing-text" class="tabular-nums">{{ __('ui.loading_tickets') }}</span>
                        <div id="tickets-pagination" class="hidden flex items-center gap-1.5">
                            <button type="button" id="page-prev-btn" class="btn btn-ghost btn-xs">{{ __('ui.previous') }}</button>
                            <span id="page-indicator" class="tabular-nums px-1.5 ltr-isolate"></span>
                            <button type="button" id="page-next-btn" class="btn btn-ghost btn-xs">{{ __('ui.next') }}</button>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>
</div>

<dialog id="create-ticket-modal" class="modal" aria-labelledby="create-ticket-title">
    <div class="modal-box bg-base-100 border saas-border max-w-lg p-6 space-y-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="create-ticket-title" class="text-base font-semibold tracking-tight">{{ __('ui.create_ticket_title') }}</h2>
                <p class="text-xs text-base-content/60 mt-0.5">{{ __('ui.create_ticket_subtitle') }}</p>
            </div>
            <button type="button" id="close-create-modal-btn" class="btn btn-ghost btn-xs btn-square" aria-label="{{ __('ui.close_modal') }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6L6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div id="create-ticket-error" role="alert" class="hidden rounded-lg border border-error/30 bg-error/10 px-3.5 py-2.5 text-sm text-error"></div>

        <form id="create-ticket-form" novalidate class="space-y-4">
            <div class="space-y-1.5">
                <label for="create-title" class="block text-xs font-medium text-base-content/80">{{ __('ui.field_title') }}</label>
                <input id="create-title" name="title" type="text" required placeholder="{{ __('ui.field_title_placeholder') }}" class="input input-bordered input-sm h-9 w-full bg-base-100">
                <p data-create-error="title" class="hidden text-xs text-error"></p>
            </div>

            <div class="space-y-1.5">
                <label for="create-description" class="block text-xs font-medium text-base-content/80">{{ __('ui.field_description') }}</label>
                <textarea id="create-description" data-voice name="description" rows="4" required placeholder="{{ __('ui.field_description_placeholder') }}" class="textarea textarea-bordered w-full text-sm bg-base-100"></textarea>
                <p data-create-error="description" class="hidden text-xs text-error"></p>
            </div>

            <div class="space-y-1.5">
                <label for="create-category" class="block text-xs font-medium text-base-content/80">{{ __('ui.field_category') }} <span class="text-base-content/45 font-normal">{{ __('ui.optional') }}</span></label>
                <select id="create-category" name="category" class="select select-bordered select-sm h-9 w-full bg-base-100">
                    @include('partials.category-options')
                </select>
                <p data-create-error="category" class="hidden text-xs text-error"></p>
            </div>

            <div id="custom-create-fields" class="space-y-4"></div>

            <div id="admin-create-fields" class="hidden grid grid-cols-2 gap-3 pt-1">
                <div class="space-y-1.5">
                    <label for="create-status" class="block text-xs font-medium text-base-content/80">{{ __('ui.field_status') }}</label>
                    <select id="create-status" name="status" class="select select-bordered select-sm h-9 w-full bg-base-100">
                        <option value="open">{{ __('ui.status_open') }}</option>
                        <option value="in_progress">{{ __('ui.status_in_progress') }}</option>
                        <option value="resolved">{{ __('ui.status_resolved') }}</option>
                        <option value="closed">{{ __('ui.status_closed') }}</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label for="create-priority" class="block text-xs font-medium text-base-content/80">{{ __('ui.field_priority') }}</label>
                    <select id="create-priority" name="priority" class="select select-bordered select-sm h-9 w-full bg-base-100">
                        <option value="low">{{ __('ui.priority_low') }}</option>
                        <option value="medium" selected>{{ __('ui.priority_medium') }}</option>
                        <option value="high">{{ __('ui.priority_high') }}</option>
                        <option value="urgent">{{ __('ui.priority_urgent') }}</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" id="cancel-create-modal-btn" class="btn btn-ghost btn-sm">{{ __('ui.cancel') }}</button>
                <button type="submit" id="submit-create-ticket-btn" class="btn btn-primary btn-sm px-5">{{ __('ui.create_ticket_title') }}</button>
            </div>
        </form>
    </div>
    <form method="dialog" class="modal-backdrop">
        <button aria-label="{{ __('ui.close_modal') }}">{{ __('ui.close_modal') }}</button>
    </form>
</dialog>
@endsection
