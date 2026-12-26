@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'ogUrl' => null,
    'ogType' => 'website',
    'canonical' => null,
    'app' => false,   // true: pagina "a tutto schermo" senza header e footer (pagina galleria)
    'fullscreen' => false,
])
@php
    // In Laravel, $app is automatically shared to all views as the Application container instance.
    // We therefore only consider it "app mode" if explicitly passed as boolean true, or via $fullscreen.
    $isApp = $fullscreen || (is_bool($app) && $app);
    // logo e icone generati dalla build Docker; la versione evita che resti in cache quello vecchio
    $logoVersion = @filemtime(public_path('build/icons/logo.svg'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ? $title.' — ' : '' }}{{ config('app.name') }}</title>
    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif

    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:title" content="{{ $title ?? config('app.name') }}">
    <meta property="og:description" content="{{ $description ?? '' }}">
    <meta property="og:url" content="{{ $ogUrl ?? url()->current() }}">
    <meta property="og:locale" content="it_IT">
    @isset($image)<meta property="og:image" content="{{ $image }}">@endisset
    <meta name="twitter:card" content="{{ isset($image) ? 'summary_large_image' : 'summary' }}">

    @if (! config('photos.indexable', false))
        <meta name="robots" content="noindex, nofollow">
    @endif

    <link rel="icon" href="{{ $logoVersion ? '/build/icons/logo.svg?v='.$logoVersion : '/icon.svg' }}" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico?v={{ $logoVersion }}" sizes="any">
    <link rel="apple-touch-icon" href="/build/icons/apple-touch-icon.png?v={{ $logoVersion }}">
    <link rel="manifest" href="/build/icons/site.webmanifest?v={{ $logoVersion }}">
    <meta name="theme-color" content="#0a0a0a">

    @isset($head){{ $head }}@endisset
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full {{ $isApp ? 'h-dvh overflow-hidden flex flex-col' : '' }}">
    <a href="#contenuto" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-neutral-900 focus:p-3">Vai al contenuto</a>

    @if (! $isApp)
        <header class="border-b border-neutral-800 bg-neutral-900/60">
            <nav class="mx-auto flex max-w-7xl items-center gap-6 px-4 py-3" aria-label="Principale">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-semibold text-neutral-100">
                    @if ($logoVersion)
                        <img src="/build/icons/logo.svg?v={{ $logoVersion }}" alt="" width="48" height="48" class="h-12 w-12">
                    @endif
                    {{ config('app.name') }}
                </a>
                <a href="{{ route('home') }}" class="text-sm text-neutral-400 hover:text-neutral-100 transition-colors">Eventi</a>
                <a href="{{ route('authors.index') }}" class="text-sm text-neutral-400 hover:text-neutral-100 transition-colors">Autori</a>
            </nav>
        </header>
    @endif

    <main id="contenuto" class="{{ $isApp ? 'min-h-0 flex-1' : 'mx-auto max-w-7xl px-4 py-8' }}">
        {{ $slot }}
    </main>

    @if (! $isApp)
        <footer class="mx-auto max-w-7xl px-4 py-8 text-sm text-neutral-500">
            &copy; {{ now()->year }} {{ config('app.name') }}
        </footer>
    @endif
</body>
</html>
