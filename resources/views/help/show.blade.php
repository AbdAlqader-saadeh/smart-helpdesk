@extends('layouts.app')

@section('title', $article->title)
@section('page', 'help')

@section('content')
<main id="main-content" class="max-w-2xl mx-auto p-4 sm:p-6 space-y-4">
    <a href="{{ url('/help/'.$organization->slug) }}" class="btn btn-ghost btn-xs">{{ __('ui.help_back') }}</a>
    <article class="saas-surface p-5 space-y-3">
        <h1 dir="auto" class="text-lg font-semibold break-words">{{ $article->title }}</h1>
        <div dir="auto" class="text-sm leading-relaxed whitespace-pre-wrap break-words">{{ $article->body }}</div>
    </article>
</main>
@endsection
