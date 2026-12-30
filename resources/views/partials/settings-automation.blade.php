<section class="saas-surface p-5 space-y-4" aria-label="{{ __('ui.automation_heading') }}">
    <h2 class="text-sm font-semibold">{{ __('ui.automation_heading') }}</h2>
    <p class="text-xs text-base-content/60">{{ __('ui.automation_hint') }}</p>
    <ul id="rules-list" class="space-y-2 text-xs"></ul>
    <form id="rule-form" class="space-y-3 rounded-lg border saas-border p-3">
        <div class="flex flex-wrap gap-2">
            <input id="rule-name" required maxlength="100" dir="auto" placeholder="{{ __('ui.rule_name') }}" aria-label="{{ __('ui.rule_name') }}" class="input input-bordered input-sm flex-1 bg-base-100">
            <select id="rule-trigger" aria-label="{{ __('ui.rule_when') }}" class="select select-bordered select-sm bg-base-100">
                @foreach (\App\Models\AutomationRule::TRIGGERS as $trigger)
                    <option value="{{ $trigger }}">{{ __('ui.trigger_'.$trigger) }}</option>
                @endforeach
            </select>
        </div>
        <div class="space-y-2">
            <p class="text-xs font-medium">{{ __('ui.rule_conditions') }}</p>
            <div id="rule-conditions" class="space-y-2"></div>
            <button type="button" id="rule-add-condition" class="btn btn-ghost btn-xs">+ {{ __('ui.add_condition') }}</button>
        </div>
        <div class="space-y-2">
            <p class="text-xs font-medium">{{ __('ui.rule_actions') }}</p>
            <div id="rule-actions" class="space-y-2"></div>
            <button type="button" id="rule-add-action" class="btn btn-ghost btn-xs">+ {{ __('ui.add_action') }}</button>
        </div>
        <datalist id="rule-categories">
            <option value="billing"></option>
            <option value="account"></option>
            <option value="technical"></option>
            <option value="general"></option>
        </datalist>
        <div class="flex gap-2 justify-end">
            <button type="button" id="rule-cancel" class="hidden btn btn-ghost btn-sm">{{ __('ui.cancel_edit') }}</button>
            <button type="submit" class="btn btn-primary btn-sm">{{ __('ui.save_rule') }}</button>
        </div>
    </form>
</section>

<section class="saas-surface p-5 space-y-3" aria-label="{{ __('ui.hours_heading') }}">
    <h2 class="text-sm font-semibold">{{ __('ui.hours_heading') }}</h2>
    <p class="text-xs text-base-content/60">{{ __('ui.hours_hint') }}</p>
    <p id="hours-status" class="text-xs font-medium"></p>
    <form id="hours-form" class="space-y-3">
        <label class="block text-xs space-y-1">
            <span>{{ __('ui.timezone') }}</span>
            <select id="hours-timezone" dir="ltr" class="select select-bordered select-sm w-full bg-base-100"></select>
        </label>
        <ul class="space-y-1">
            @foreach (range(0, 6) as $day)
                <li class="flex items-center gap-2 text-xs" data-day="{{ $day }}">
                    <label class="flex items-center gap-1.5 w-28"><input type="checkbox" data-open-day class="checkbox checkbox-xs"><span>{{ __('ui.day_'.$day) }}</span></label>
                    <input type="time" data-from value="09:00" aria-label="{{ __('ui.day_'.$day).' '.__('ui.opens_at') }}" class="input input-bordered input-xs bg-base-100">
                    <span>–</span>
                    <input type="time" data-to value="17:00" aria-label="{{ __('ui.day_'.$day).' '.__('ui.closes_at') }}" class="input input-bordered input-xs bg-base-100">
                </li>
            @endforeach
        </ul>
        <label class="block text-xs space-y-1">
            <span>{{ __('ui.holidays_label') }}</span>
            <textarea id="hours-holidays" dir="ltr" rows="3" placeholder="2027-01-01" class="textarea textarea-bordered textarea-sm w-full bg-base-100"></textarea>
        </label>
        <div class="flex gap-2 justify-end">
            <button type="button" id="hours-reset" class="btn btn-ghost btn-sm">{{ __('ui.hours_reset') }}</button>
            <button type="submit" class="btn btn-primary btn-sm">{{ __('ui.save_hours') }}</button>
        </div>
    </form>
</section>

<section class="saas-surface p-5 space-y-3" aria-label="{{ __('ui.retention_heading') }}">
    <h2 class="text-sm font-semibold">{{ __('ui.retention_heading') }}</h2>
    <p role="alert" class="alert alert-warning text-xs">{{ __('ui.retention_warning') }}</p>
    <form id="retention-form" class="flex flex-wrap items-end gap-2">
        <label class="block text-xs space-y-1 flex-1">
            <span>{{ __('ui.retention_days') }}</span>
            <input id="retention-days" type="number" min="1" max="3650" dir="ltr" placeholder="{{ __('ui.retention_off') }}" class="input input-bordered input-sm w-full bg-base-100">
        </label>
        <button type="submit" class="btn btn-primary btn-sm">{{ __('ui.save') }}</button>
    </form>
</section>
