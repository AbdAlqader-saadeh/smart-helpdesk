@extends('layouts.app')

@section('title', __('ui.account_'.$mode))
@section('page', 'account')
@section('body-attrs')data-mode="{{ $mode }}" data-token="{{ $token ?? '' }}"@endsection

@section('content')
<main id="main-content" class="min-h-screen flex flex-col items-center justify-center px-4 py-12">
    <div class="w-full max-w-sm saas-surface p-6 space-y-4">
        <h1 class="text-lg font-semibold text-center">{{ __('ui.account_'.$mode) }}</h1>
        <p id="account-message" role="alert" class="hidden rounded-lg border saas-border px-3 py-2 text-sm"></p>

        <form id="account-form" class="space-y-3">
            @if ($mode === 'invite')
                <input name="name" type="text" required maxlength="255" autocomplete="name" placeholder="{{ __('ui.full_name') }}" aria-label="{{ __('ui.full_name') }}" class="input input-bordered input-sm h-9 w-full bg-base-100">
            @else
                <input name="email" type="email" required dir="ltr" autocomplete="email" placeholder="{{ __('ui.email') }}" aria-label="{{ __('ui.email') }}" class="input input-bordered input-sm h-9 w-full bg-base-100">
            @endif
            @if ($mode !== 'forgot')
                <input name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="{{ __('ui.password') }}" aria-label="{{ __('ui.password') }}" class="input input-bordered input-sm h-9 w-full bg-base-100">
                <input name="password_confirmation" type="password" required autocomplete="new-password" placeholder="{{ __('ui.confirm_password') }}" aria-label="{{ __('ui.confirm_password') }}" class="input input-bordered input-sm h-9 w-full bg-base-100">
            @endif
            <button type="submit" class="btn btn-primary btn-sm h-9 w-full">{{ __('ui.account_submit_'.$mode) }}</button>
        </form>

        <a href="{{ route('login') }}" class="block text-center text-xs link">{{ __('ui.sign_in') }}</a>
    </div>
</main>
@endsection
