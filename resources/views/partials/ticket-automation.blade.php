<section id="auto-reply-section" class="hidden saas-surface p-5 space-y-3" aria-label="{{ __('ai_automation.feedback_heading') }}">
    <h2 class="text-xs font-medium uppercase tracking-wider text-base-content/55">{{ __('ai_automation.feedback_heading') }}</h2>
    <p id="auto-reply-state" class="text-sm"></p>
    <div id="auto-reply-actions" class="hidden space-y-2">
        <p class="text-sm">{{ __('ai_automation.feedback_question') }}</p>
        <button type="button" data-solved="1" class="btn btn-primary btn-sm w-full">{{ __('ai_automation.feedback_solved') }}</button>
        <button type="button" data-solved="0" class="btn btn-ghost btn-sm w-full border saas-border">{{ __('ai_automation.feedback_human') }}</button>
    </div>
</section>

<section id="quality-section" class="hidden saas-surface p-5 space-y-3" aria-label="{{ __('ai_automation.quality_heading') }}">
    <h2 class="text-xs font-medium uppercase tracking-wider text-base-content/55">{{ __('ai_automation.quality_heading') }}</h2>
    <dl class="space-y-1.5 text-xs">
        @foreach (['clarity', 'tone', 'resolution'] as $criterion)
            <div class="flex justify-between gap-2">
                <dt class="text-base-content/60">{{ __("ai_automation.quality_{$criterion}") }}</dt>
                <dd data-quality="{{ $criterion }}" dir="ltr" class="font-medium tabular-nums"></dd>
            </div>
        @endforeach
    </dl>
    <p id="quality-note" dir="auto" class="text-sm break-words"></p>
</section>
