@extends('layouts.app')

@section('title', __('ui.analytics_heading'))
@section('page', 'analytics')

@section('content')
<div class="min-h-screen flex bg-base-200">
    @include('partials.sidebar', ['activeNav' => 'analytics'])

    <div class="flex-1 min-w-0 lg:ps-64 flex flex-col">
        <header class="sticky top-0 z-20 h-14 px-4 sm:px-6 bg-base-100/90 backdrop-blur-md border-b saas-border flex items-center gap-3">
            <button type="button" id="sidebar-open-btn" class="btn btn-ghost btn-sm btn-square lg:hidden" aria-label="{{ __('ui.open_menu') }}" aria-controls="app-sidebar" aria-expanded="false">☰</button>
            <h1 class="text-sm font-semibold tracking-tight">{{ __('ui.analytics_heading') }}</h1>
        </header>

        <main id="main-content" class="p-4 sm:p-6 space-y-5 max-w-4xl w-full">
            <p id="analytics-error" role="alert" class="hidden text-sm text-error"></p>
            <dl id="analytics-cards" class="grid grid-cols-2 md:grid-cols-3 gap-3"></dl>
            <div id="analytics-charts" class="grid md:grid-cols-2 gap-3"></div>
        </main>
    </div>
</div>
@endsection
