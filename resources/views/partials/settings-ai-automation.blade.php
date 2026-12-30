<section class="saas-surface p-5 space-y-3" aria-label="{{ __('ai_automation.settings_heading') }}">
    <h2 class="text-sm font-semibold">{{ __('ai_automation.settings_heading') }}</h2>
    @foreach (['auto_reply_enabled' => 'auto_reply', 'quality_scoring_enabled' => 'quality'] as $name => $key)
        <label class="flex items-start gap-2 text-sm">
            <input type="checkbox" data-ai-setting="{{ $name }}" disabled class="checkbox checkbox-sm">
            <span>
                {{ __("ai_automation.{$key}_setting") }}
                <span class="block text-xs text-base-content/60">{{ __("ai_automation.{$key}_hint") }}</span>
            </span>
        </label>
    @endforeach
</section>
