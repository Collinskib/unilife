@props(['wide' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'UniLife') }}</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="64x64" href="/favicon.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.ga4')
    @include('partials.ui-extras')
</head>
<body class="font-sans antialiased bg-uni-teal text-white">
    <div class="min-h-screen flex {{ $wide ? 'sm:items-center sm:justify-center sm:p-7' : 'flex-col lg:flex-row lg:items-stretch' }}">
        @unless($wide)
        {{-- Brand panel — desktop only --}}
        <div class="hidden lg:flex lg:w-[44%] xl:w-1/2 relative flex-col justify-between overflow-hidden bg-gradient-to-br from-uni-tealdeep via-uni-teal to-uni-tealdeep p-12 uni-glow-breathe">
            <div class="absolute inset-0 opacity-25" style="background:radial-gradient(ellipse at 75% 15%, rgba(245,184,0,.45), transparent 55%),radial-gradient(ellipse at 10% 85%, rgba(245,184,0,.2), transparent 50%)"></div>
            <a href="/" class="relative flex items-center gap-2.5">
                <span class="w-11 h-11 rounded-2xl bg-uni-gold flex items-center justify-center">
                    <svg class="w-6 h-6 text-uni-tealdeep" fill="currentColor" viewBox="0 0 24 24"><path d="M12 3 1 9l11 6 9-4.91V17h2V9L12 3z"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg>
                </span>
                <span class="text-2xl font-extrabold tracking-tight">Uni<span class="text-uni-gold">Life</span></span>
            </a>
            <div class="relative">
                <h2 class="text-3xl xl:text-4xl font-extrabold leading-tight">Your campus,<br><span class="text-uni-gold">all in one place.</span></h2>
                <p class="text-white/60 mt-3 max-w-sm">Events, friends, marketplace, study groups and venue guides — built for Kenyan students.</p>
                <div class="flex gap-6 mt-8">
                    <div><div class="text-2xl font-extrabold text-uni-gold">{{ \App\Models\University::count() }}</div><div class="text-xs text-white/50">universities listed</div></div>
                    <div><div class="text-2xl font-extrabold text-uni-gold">Free</div><div class="text-xs text-white/50">to join</div></div>
                    <div><div class="text-2xl font-extrabold text-uni-gold">Kenya</div><div class="text-xs text-white/50">campus focus</div></div>
                </div>
            </div>
            <svg class="absolute bottom-0 left-0 w-full text-uni-tealdeep/50" viewBox="0 0 800 80" preserveAspectRatio="none" fill="currentColor"><path d="M0,50 C160,80 320,20 480,45 C640,70 720,30 800,55 L800,80 L0,80 Z"/></svg>
        </div>

        <div class="flex-1 flex flex-col items-center justify-center px-4 py-10 lg:py-0">
            <a href="/" class="flex lg:hidden items-center gap-2.5 mb-6">
                <span class="w-11 h-11 rounded-2xl bg-uni-gold flex items-center justify-center">
                    <svg class="w-6 h-6 text-uni-tealdeep" fill="currentColor" viewBox="0 0 24 24"><path d="M12 3 1 9l11 6 9-4.91V17h2V9L12 3z"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg>
                </span>
                <span class="text-2xl font-extrabold tracking-tight">Uni<span class="text-uni-gold">Life</span></span>
            </a>
            <div class="w-full {{ $wide ? '' : 'sm:max-w-md bg-uni-cream text-uni-ink shadow-2xl rounded-[28px] px-6 py-8 ring-1 ring-black/5' }} uni-reveal">
                {{ $slot }}
            </div>
        </div>
        @else
        <div class="w-full uni-reveal">{{ $slot }}</div>
        @endunless
    </div>
</body>
</html>
