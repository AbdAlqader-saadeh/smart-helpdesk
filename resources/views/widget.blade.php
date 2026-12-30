@extends('layouts.app')

@section('title', $company)
@section('page', 'widget')
@section('body-attrs')data-widget-key="{{ $key }}"@endsection

@section('content')
<main id="main-content" class="min-h-screen bg-base-100 p-4 space-y-4">
    <h1 dir="auto" class="text-base font-semibold">{{ $company }}</h1>

    <form id="widget-ask" class="space-y-2">
        <label for="widget-question" class="text-xs font-medium">{{ __('ui.widget_ask_label') }}</label>
        <textarea id="widget-question" required minlength="3" maxlength="1000" rows="2" dir="auto" class="textarea textarea-bordered w-full text-sm"></textarea>
        <button type="submit" class="btn btn-primary btn-sm w-full">{{ __('ui.assistant_send') }}</button>
        <p id="widget-answer" role="status" dir="auto" class="hidden rounded-lg border saas-border p-3 text-sm whitespace-pre-wrap break-words"></p>
    </form>

    <form id="widget-message" class="space-y-2 border-t saas-border pt-4">
        <h2 class="text-xs font-medium">{{ __('ui.widget_contact_heading') }}</h2>
        <input name="name" required maxlength="100" autocomplete="name" dir="auto" placeholder="{{ __('ui.full_name') }}" aria-label="{{ __('ui.full_name') }}" class="input input-bordered input-sm w-full">
        <input name="email" type="email" required maxlength="255" autocomplete="email" dir="ltr" placeholder="{{ __('ui.email') }}" aria-label="{{ __('ui.email') }}" class="input input-bordered input-sm w-full">
        <textarea name="message" required minlength="3" maxlength="4000" rows="3" dir="auto" placeholder="{{ __('ui.widget_message') }}" aria-label="{{ __('ui.widget_message') }}" class="textarea textarea-bordered w-full text-sm"></textarea>
        <button type="submit" class="btn btn-ghost btn-sm w-full border saas-border">{{ __('ui.widget_send') }}</button>
        <p id="widget-sent" role="status" class="hidden text-sm"></p>
    </form>
</main>
@endsection
