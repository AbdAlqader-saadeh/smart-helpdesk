@extends('layouts.app')

@section('title', __('ui.sso_heading'))
@section('page', 'sso')

@section('content')
<main id="main-content" class="min-h-screen flex flex-col items-center justify-center px-4 py-12">
    <div class="w-full max-w-sm saas-surface p-6 space-y-4">
        <h1 class="text-lg font-semibold text-center">{{ __('ui.sso_heading') }}</h1>
        @if ($token ?? null)
            <div id="sso-result" data-token="{{ $token }}" data-user="{{ json_encode($user) }}" class="text-center text-sm">{{ __('ui.sso_signing_in') }}</div>
        @else
            @if ($failed)
                <p role="alert" class="text-sm text-error">{{ __($failed === '2fa' ? 'ui.sso_use_password' : 'ui.sso_failed') }}</p>
            @endif
            <form id="sso-form" class="space-y-3">
                <input id="sso-org" required maxlength="255" dir="ltr" value="{{ $org ?? '' }}" placeholder="{{ __('ui.sso_company') }}" aria-label="{{ __('ui.sso_company') }}" class="input input-bordered input-sm h-9 w-full bg-base-100">
                <button type="submit" class="btn btn-primary btn-sm h-9 w-full">{{ __('ui.sign_in') }}</button>
            </form>
            <a href="{{ route('login') }}" class="block text-center text-xs link">{{ __('ui.sso_back') }}</a>
        @endif
    </div>
</main>
@endsection
