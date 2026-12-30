@extends('layouts.app')

@section('title', __('ui.kb_title'))
@section('page', 'knowledge-base')

@section('content')
<div class="min-h-screen flex bg-base-200">
    @include('partials.sidebar', ['activeNav' => 'knowledge-base'])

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
                <h1 class="text-sm font-semibold tracking-tight truncate">{{ __('ui.kb_heading') }}</h1>
            </div>

            <a id="kb-help-link" class="hidden btn btn-ghost btn-sm ms-auto" target="_blank" rel="noopener">{{ __('ui.help_view_public') }}</a>
            <button type="button" id="kb-new-btn" class="hidden btn btn-primary btn-sm">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
                <span>{{ __('ui.kb_new_article') }}</span>
            </button>
        </header>

        <main id="main-content" class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-6 space-y-6">
            <section id="kb-auth-gate" class="hidden saas-surface p-10 text-center max-w-md mx-auto mt-8 space-y-4">
                <h2 id="kb-gate-title" class="text-base font-semibold">{{ __('ui.kb_admin_only_title') }}</h2>
                <p id="kb-gate-desc" class="text-sm text-base-content/60">{{ __('ui.kb_admin_only_desc') }}</p>
                <div class="flex items-center justify-center gap-2">
                    <a href="{{ route('dashboard') }}" class="btn btn-ghost btn-sm">{{ __('ui.back_to_tickets') }}</a>
                    <a href="{{ route('login') }}" id="kb-gate-signin" class="btn btn-primary btn-sm">{{ __('ui.sign_in') }}</a>
                </div>
            </section>

            <div id="kb-content" class="hidden space-y-5">
                <p class="text-sm text-base-content/65">{{ __('ui.kb_subheading') }}</p>

                <div id="kb-error" role="alert" class="hidden saas-surface border-error/30 bg-error/10 p-4 text-sm text-error"></div>

                <section class="saas-surface overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-start border-collapse">
                            <thead>
                                <tr class="border-b saas-border bg-base-200/60 text-[11px] font-medium uppercase tracking-wider text-base-content/55">
                                    <th scope="col" class="py-2.5 px-4 text-start">{{ __('ui.kb_col_article') }}</th>
                                    <th scope="col" class="py-2.5 px-4 w-24 text-start">{{ __('ui.kb_col_locale') }}</th>
                                    <th scope="col" class="py-2.5 px-4 w-28 text-start">{{ __('ui.kb_col_status') }}</th>
                                    <th scope="col" class="py-2.5 px-4 w-32 text-start">{{ __('ui.kb_col_chunks') }}</th>
                                    <th scope="col" class="py-2.5 px-4 w-36 text-end">{{ __('ui.kb_col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody id="kb-table-body" class="divide-y saas-border text-sm">
                                @for ($i = 0; $i < 4; $i++)
                                    <tr>
                                        <td class="py-3.5 px-4 space-y-1.5">
                                            <div class="skeleton h-4 w-48 max-w-full"></div>
                                            <div class="skeleton h-3 w-72 max-w-full"></div>
                                        </td>
                                        <td class="py-3.5 px-4"><div class="skeleton h-5 w-10 rounded-full"></div></td>
                                        <td class="py-3.5 px-4"><div class="skeleton h-5 w-16 rounded-full"></div></td>
                                        <td class="py-3.5 px-4"><div class="skeleton h-4 w-20"></div></td>
                                        <td class="py-3.5 px-4"><div class="skeleton h-6 w-24 ms-auto"></div></td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>

                    <div id="kb-empty" class="hidden py-14 px-6 text-center space-y-3">
                        <h3 class="text-sm font-semibold">{{ __('ui.kb_empty_title') }}</h3>
                        <p class="text-sm text-base-content/60 max-w-sm mx-auto">{{ __('ui.kb_empty_desc') }}</p>
                        <button type="button" id="kb-empty-new-btn" class="btn btn-primary btn-sm">{{ __('ui.kb_new_article') }}</button>
                    </div>
                </section>
            </div>
        </main>
    </div>
</div>

<dialog id="kb-modal" class="modal" aria-labelledby="kb-modal-title">
    <div class="modal-box bg-base-100 border saas-border max-w-2xl p-6 space-y-5">
        <div class="flex items-start justify-between gap-4">
            <h2 id="kb-modal-title" class="text-base font-semibold tracking-tight">{{ __('ui.kb_modal_create') }}</h2>
            <button type="button" id="kb-modal-close" class="btn btn-ghost btn-xs btn-square" aria-label="{{ __('ui.close_modal') }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6L6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div id="kb-form-error" role="alert" class="hidden rounded-lg border border-error/30 bg-error/10 px-3.5 py-2.5 text-sm text-error"></div>

        <form id="kb-form" novalidate class="space-y-4">
            <div class="grid sm:grid-cols-4 gap-3">
                <div class="sm:col-span-3 space-y-1.5">
                    <label for="kb-title" class="block text-xs font-medium text-base-content/80">{{ __('ui.field_title') }}</label>
                    <input id="kb-title" name="title" type="text" dir="auto" required class="input input-bordered input-sm h-9 w-full bg-base-100">
                    <p data-kb-error="title" class="hidden text-xs text-error"></p>
                </div>
                <div class="space-y-1.5">
                    <label for="kb-locale" class="block text-xs font-medium text-base-content/80">{{ __('ui.kb_field_locale') }}</label>
                    <select id="kb-locale" name="locale" class="select select-bordered select-sm h-9 w-full bg-base-100">
                        <option value="en">English (EN)</option>
                        <option value="ar">العربية (AR)</option>
                    </select>
                    <p data-kb-error="locale" class="hidden text-xs text-error"></p>
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="kb-body" class="block text-xs font-medium text-base-content/80">{{ __('ui.kb_field_body') }}</label>
                <textarea id="kb-body" name="body" rows="8" dir="auto" required placeholder="{{ __('ui.kb_field_body_placeholder') }}" class="textarea textarea-bordered w-full text-sm bg-base-100"></textarea>
                <p data-kb-error="body" class="hidden text-xs text-error"></p>
            </div>

            <label class="flex items-center gap-2 text-sm cursor-pointer">
                <input id="kb-published" name="is_published" type="checkbox" checked class="checkbox checkbox-primary checkbox-sm">
                <span>{{ __('ui.kb_field_published') }}</span>
            </label>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" id="kb-cancel-btn" class="btn btn-ghost btn-sm">{{ __('ui.cancel') }}</button>
                <button type="submit" id="kb-submit-btn" class="btn btn-primary btn-sm px-5">{{ __('ui.save_changes') }}</button>
            </div>
        </form>
    </div>
    <form method="dialog" class="modal-backdrop">
        <button aria-label="{{ __('ui.close_modal') }}">{{ __('ui.close_modal') }}</button>
    </form>
</dialog>

<dialog id="kb-delete-modal" class="modal" aria-labelledby="kb-delete-title">
    <div class="modal-box bg-base-100 border saas-border max-w-sm p-6 space-y-4">
        <div class="space-y-1">
            <h2 id="kb-delete-title" class="text-base font-semibold">{{ __('ui.kb_delete_title') }}</h2>
            <p class="text-sm text-base-content/65">{{ __('ui.kb_delete_desc') }}</p>
        </div>
        <div class="flex items-center justify-end gap-2">
            <button type="button" id="kb-cancel-delete-btn" class="btn btn-ghost btn-sm">{{ __('ui.cancel') }}</button>
            <button type="button" id="kb-confirm-delete-btn" class="btn btn-error btn-sm">{{ __('ui.kb_delete_confirm') }}</button>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop">
        <button aria-label="{{ __('ui.close_modal') }}">{{ __('ui.close_modal') }}</button>
    </form>
</dialog>
@endsection
