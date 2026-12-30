@php
    $activeLocale = app()->getLocale() === 'ar' ? 'ar' : 'en';
    $isRtl = $activeLocale === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ $activeLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" data-theme="helpdesk-light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('ui.landing_title'))</title>
    <meta name="description" content="{{ __('ui.meta_description') }}">
    @if (config('broadcasting.default') === 'reverb')
        {{-- The app key is public by design; the secret never leaves the server. --}}
        <meta name="reverb" content="{{ json_encode(['key' => config('broadcasting.connections.reverb.key'), 'host' => config('broadcasting.connections.reverb.options.host'), 'port' => (int) config('broadcasting.connections.reverb.options.port'), 'scheme' => config('broadcasting.connections.reverb.options.scheme')]) }}">
    @endif

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('helpdesk_theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var theme = saved === 'helpdesk-dark' || saved === 'helpdesk-light'
                    ? saved
                    : (prefersDark ? 'helpdesk-dark' : 'helpdesk-light');
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'helpdesk-light');
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-base-200 text-base-content antialiased selection:bg-primary/20 selection:text-base-content" data-page="@yield('page', 'landing')" data-locale="{{ $activeLocale }}" @yield('body-attrs')>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:start-3 focus:z-50 btn btn-sm btn-primary">
        {{ __('ui.skip_to_content') }}
    </a>

    @yield('content')

    <div
        id="toast-container"
        class="fixed bottom-4 end-4 z-[60] flex flex-col gap-2 w-[calc(100vw-2rem)] max-w-sm pointer-events-none"
        role="status"
        aria-live="polite"
        aria-atomic="false"
    ></div>

    @include('partials.icons')
</body>
</html>
