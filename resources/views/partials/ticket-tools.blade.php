<section id="tags-section" class="hidden saas-surface p-5 space-y-3" aria-label="{{ __('ui.tags_heading') }}">
    <h2 class="text-xs font-medium uppercase tracking-wider text-base-content/55">{{ __('ui.tags_heading') }}</h2>
    <ul id="tags-list" class="flex flex-wrap gap-1.5"></ul>
    <form id="tag-form" class="flex gap-2">
        <input id="tag-input" type="text" list="tag-suggestions" required maxlength="50" dir="auto" aria-label="{{ __('ui.tag_new') }}" placeholder="{{ __('ui.tag_new') }}" class="input input-bordered input-sm h-9 flex-1 min-w-0 bg-base-100">
        <datalist id="tag-suggestions"></datalist>
        <button type="submit" class="btn btn-ghost btn-sm border saas-border">{{ __('ui.tag_add') }}</button>
    </form>
</section>

<section id="merge-section" class="hidden saas-surface p-5 space-y-3" aria-label="{{ __('ui.merge_heading') }}">
    <h2 class="text-xs font-medium uppercase tracking-wider text-base-content/55">{{ __('ui.merge_heading') }}</h2>
    <p class="text-[11px] text-base-content/55">{{ __('ui.merge_hint') }}</p>
    <select id="merge-target" aria-label="{{ __('ui.merge_target') }}" class="select select-bordered select-sm h-9 w-full bg-base-100"></select>
    <button type="button" id="merge-btn" class="btn btn-ghost btn-sm w-full border saas-border">{{ __('ui.merge_button') }}</button>
</section>
