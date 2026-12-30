<section id="assignment-section" class="hidden saas-surface p-5 space-y-3" aria-label="{{ __('ui.assignment_heading') }}">
    <h2 class="text-xs font-medium uppercase tracking-wider text-base-content/55">{{ __('ui.assignment_heading') }}</h2>
    <label class="block space-y-1">
        <span class="text-xs font-medium text-base-content/75">{{ __('ui.assignee') }}</span>
        <select id="assignee-select" class="select select-bordered select-sm h-9 w-full bg-base-100"></select>
    </label>
    <label class="block space-y-1">
        <span class="text-xs font-medium text-base-content/75">{{ __('ui.team') }}</span>
        <select id="team-select" class="select select-bordered select-sm h-9 w-full bg-base-100"></select>
    </label>
    <dl id="sla-list" class="pt-1 space-y-1.5 text-xs"></dl>
</section>

<section id="attachments-section" class="hidden saas-surface p-5 space-y-3" aria-label="{{ __('ui.attachments_heading') }}">
    <h2 class="text-xs font-medium uppercase tracking-wider text-base-content/55">{{ __('ui.attachments_heading') }}</h2>
    <ul id="attachments-list" class="space-y-1.5 text-xs"></ul>
    <form id="attachment-form" class="space-y-2">
        <input id="attachment-input" type="file" required accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.log,.csv" aria-label="{{ __('ui.attachments_heading') }}" class="file-input file-input-bordered file-input-sm w-full">
        <label id="attachment-internal-row" class="hidden flex items-center gap-2 text-xs">
            <input id="attachment-internal" type="checkbox" class="checkbox checkbox-xs">
            <span>{{ __('ui.staff_only') }}</span>
        </label>
        <p class="text-[11px] text-base-content/50">{{ __('ui.attachments_hint') }}</p>
        <button type="submit" class="btn btn-ghost btn-sm w-full border saas-border">{{ __('ui.upload_file') }}</button>
    </form>
</section>

<section id="history-section" class="hidden saas-surface p-5 space-y-3" aria-label="{{ __('ui.history_heading') }}">
    <h2 class="text-xs font-medium uppercase tracking-wider text-base-content/55">{{ __('ui.history_heading') }}</h2>
    <ul id="history-list" class="space-y-2 text-xs max-h-72 overflow-y-auto"></ul>
</section>
