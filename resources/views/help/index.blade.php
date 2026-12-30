@extends('layouts.app')

@section('title', __('ui.help_title', ['company' => $organization->name]))
@section('page', 'help')

@section('content')
<main id="main-content" class="max-w-2xl mx-auto p-4 sm:p-6 space-y-5">
    <header class="flex items-center justify-between gap-3">
        <h1 dir="auto" class="text-lg font-semibold">{{ __('ui.help_title', ['company' => $organization->name]) }}</h1>
        <a class="btn btn-ghost btn-xs" href="?lang={{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}">{{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}</a>
    </header>

    <form method="get" role="search" class="flex gap-2">
        <input type="search" name="q" value="{{ $search }}" maxlength="100" dir="auto" placeholder="{{ __('ui.help_search') }}" aria-label="{{ __('ui.help_search') }}" class="input input-bordered input-sm h-9 flex-1 bg-base-100">
        <button type="submit" class="btn btn-primary btn-sm h-9">{{ __('ui.help_search_btn') }}</button>
    </form>

    <ul class="space-y-3">
        @forelse ($articles as $article)
            <li class="saas-surface p-4 space-y-1">
                <a href="{{ url('/help/'.$organization->slug.'/'.$article->slug) }}" dir="auto" class="block text-sm font-medium link link-hover">{{ $article->title }}</a>
                <p dir="auto" class="text-xs text-base-content/60 break-words">{{ \Illuminate\Support\Str::limit($article->body, 160) }}</p>
            </li>
        @empty
            <li class="text-sm text-base-content/60">{{ __('ui.help_no_results') }}</li>
        @endforelse
    </ul>

    @if ($articles->hasPages())
        <nav class="flex justify-between gap-2">
            @if ($articles->previousPageUrl())<a class="btn btn-ghost btn-sm" href="{{ $articles->previousPageUrl() }}">{{ __('ui.help_previous') }}</a>@else<span></span>@endif
            @if ($articles->nextPageUrl())<a class="btn btn-ghost btn-sm" href="{{ $articles->nextPageUrl() }}">{{ __('ui.help_next') }}</a>@endif
        </nav>
    @endif
</main>
@endsection
