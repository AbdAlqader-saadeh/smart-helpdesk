<section class="saas-surface p-5 space-y-4" aria-label="{{ __('ui.channels_heading') }}">
    <h2 class="text-sm font-semibold">{{ __('ui.channels_heading') }}</h2>
    <p class="text-xs text-base-content/60">{{ __('ui.channels_hint') }}</p>
    <p id="channel-result" dir="ltr" class="hidden text-xs break-all select-all whitespace-pre-wrap rounded-lg border saas-border p-2"></p>
    <ul class="space-y-3">
        @foreach ([
            'email' => [__('ui.channel_email'), []],
            'telegram' => ['Telegram', ['bot_token' => 'Bot token']],
            'whatsapp' => ['WhatsApp', ['phone_number_id' => 'Phone number ID', 'access_token' => 'Access token', 'app_secret' => 'App secret']],
            'widget' => [__('ui.channel_widget'), []],
        ] as $type => [$label, $fields])
            <li class="rounded-lg border saas-border p-3 space-y-2">
                <form data-channel="{{ $type }}" class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-medium">{{ $label }}</span>
                        <span data-channel-status class="hidden badge badge-success badge-sm">{{ __('ui.connected') }}</span>
                    </div>
                    @foreach ($fields as $name => $placeholder)
                        <input name="{{ $name }}" type="password" required autocomplete="off" dir="ltr" placeholder="{{ $placeholder }}" aria-label="{{ $label }} {{ $placeholder }}" class="input input-bordered input-sm w-full bg-base-100">
                    @endforeach
                    <div class="flex gap-2 justify-end">
                        <button type="button" data-channel-disconnect class="hidden btn btn-ghost btn-xs text-error">{{ __('ui.disconnect') }}</button>
                        <button type="submit" class="btn btn-primary btn-xs">{{ __('ui.connect') }}</button>
                    </div>
                </form>
            </li>
        @endforeach
    </ul>
</section>

<section class="saas-surface p-5 space-y-4" aria-label="Webhooks">
    <h2 class="text-sm font-semibold">Webhooks &amp; Slack</h2>
    <form id="webhook-form" class="space-y-2">
        <div class="flex gap-2">
            <select id="webhook-type" aria-label="{{ __('ui.webhook_type') }}" class="select select-bordered select-sm bg-base-100">
                <option value="slack">Slack</option>
                <option value="generic">Webhook</option>
            </select>
            <input id="webhook-url" type="url" required dir="ltr" placeholder="https://" aria-label="URL" class="input input-bordered input-sm flex-1 bg-base-100">
        </div>
        <div class="flex flex-wrap gap-3 text-xs">
            @foreach (\App\Models\Webhook::EVENTS as $event)
                <label class="flex items-center gap-1.5"><input type="checkbox" name="events" value="{{ $event }}" checked class="checkbox checkbox-xs"><span dir="ltr">{{ $event }}</span></label>
            @endforeach
        </div>
        <button type="submit" class="btn btn-primary btn-sm">{{ __('ui.add_webhook') }}</button>
    </form>
    <p id="webhook-secret" class="hidden text-xs break-all select-all rounded-lg border saas-border p-2"></p>
    <ul id="webhooks-list" class="space-y-1 text-xs"></ul>
</section>
