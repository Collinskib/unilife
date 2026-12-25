@props(['wide' => false, 'title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name', 'UniLife') }}</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="64x64" href="/favicon.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.ga4')
    @include('partials.ui-extras')
</head>
<body class="font-sans antialiased bg-uni-teal text-white">
    <div class="min-h-screen flex {{ $wide ? 'sm:items-center sm:justify-center sm:p-7' : 'flex-col items-center justify-center px-4 py-10' }}">
        @unless($wide)
        <a href="/" class="flex items-center gap-2.5 mb-6">
            <span class="w-11 h-11 rounded-2xl bg-uni-gold flex items-center justify-center">
                <svg class="w-6 h-6 text-uni-tealdeep" fill="currentColor" viewBox="0 0 24 24"><path d="M12 3 1 9l11 6 9-4.91V17h2V9L12 3z"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg>
            </span>
            <span class="text-2xl font-extrabold tracking-tight">Uni<span class="text-uni-gold">Life</span></span>
        </a>
        <div class="w-full sm:max-w-md bg-uni-cream text-uni-ink shadow-2xl rounded-3xl px-6 py-7 uni-reveal">
            {{ $slot }}
        </div>
        @else
        <div class="w-full uni-reveal">{{ $slot }}</div>
        @endunless
    </div>
@include('partials.cookie-consent')
</body>
</html>
