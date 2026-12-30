<section class="saas-surface p-5 space-y-3" aria-label="{{ __('ui.custom_fields_heading') }}">
    <h2 class="text-sm font-semibold">{{ __('ui.custom_fields_heading') }}</h2>
    <p class="text-xs text-base-content/60">{{ __('ui.custom_fields_hint') }}</p>
    <form id="ticket-field-form" class="space-y-2">
        <div class="flex gap-2">
            <input name="label" required maxlength="60" dir="auto" placeholder="{{ __('ui.custom_field_label') }}" aria-label="{{ __('ui.custom_field_label') }}" class="input input-bordered input-sm flex-1 bg-base-100">
            <select name="type" aria-label="{{ __('ui.custom_field_type') }}" class="select select-bordered select-sm bg-base-100">
                @foreach (\App\Models\TicketField::TYPES as $type)
                    <option value="{{ $type }}">{{ __('ui.custom_field_'.$type) }}</option>
                @endforeach
            </select>
        </div>
        <input name="options" dir="auto" placeholder="{{ __('ui.custom_field_options') }}" aria-label="{{ __('ui.custom_field_options') }}" class="hidden input input-bordered input-sm w-full bg-base-100">
        <div class="flex flex-wrap items-center gap-3 text-xs">
            <label class="flex items-center gap-1.5"><input type="checkbox" name="is_required" class="checkbox checkbox-xs"><span>{{ __('ui.custom_field_required') }}</span></label>
            <label class="flex items-center gap-1.5"><input type="checkbox" name="is_staff_only" class="checkbox checkbox-xs"><span>{{ __('ui.custom_field_staff_only') }}</span></label>
            <button type="submit" class="btn btn-primary btn-xs ms-auto">{{ __('ui.custom_field_add') }}</button>
        </div>
    </form>
    <ul id="ticket-fields-list" class="space-y-1 text-xs"></ul>
</section>

<section class="saas-surface p-5 space-y-3" aria-label="SCIM">
    <h2 class="text-sm font-semibold">{{ __('ui.scim_heading') }}</h2>
    <p class="text-xs text-base-content/60">{{ __('ui.scim_hint') }}</p>
    <p id="scim-status" class="hidden badge badge-success badge-sm"></p>
    <p id="scim-result" dir="ltr" class="text-xs break-all select-all whitespace-pre-wrap"></p>
    <form id="scim-form" class="flex flex-wrap gap-2 justify-end">
        <input name="password" type="password" required autocomplete="current-password" dir="ltr" placeholder="{{ __('ui.scim_password') }}" aria-label="{{ __('ui.scim_password') }}" class="input input-bordered input-sm flex-1 bg-base-100">
        <button type="button" id="scim-revoke" class="hidden btn btn-ghost btn-sm text-error">{{ __('ui.disconnect') }}</button>
        <button type="submit" class="btn btn-primary btn-sm">{{ __('ui.scim_generate') }}</button>
    </form>
</section>
