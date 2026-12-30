<div id="canned-row" class="hidden flex flex-wrap items-center gap-2">
    <select id="canned-select" aria-label="{{ __('ui.canned_heading') }}" class="select select-bordered select-sm h-9 flex-1 min-w-40 bg-base-100">
        <option value="">{{ __('ui.canned_choose') }}</option>
    </select>
    <button type="button" id="canned-save-btn" class="btn btn-ghost btn-xs">{{ __('ui.canned_save') }}</button>
    <button type="button" id="canned-delete-btn" class="hidden btn btn-ghost btn-xs text-error">{{ __('ui.canned_delete') }}</button>
</div>
