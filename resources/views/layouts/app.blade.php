<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'UniLife') }}</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="64x64" href="/favicon.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="preload" href="/fonts/figtree-latin.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.ga4')
</head>
<body class="font-sans antialiased bg-uni-tealdeep text-white min-h-screen">
@php $navUser = auth()->user(); @endphp
@php
    $side = [
        ['Home', 'events.index', 'events.index', 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75'],
        ['Events', 'events.index', 'events.*', 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5'],
        ['People', 'people.index', 'people.*', 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
        ['Sell (Marketplace)', 'listings.index', 'listings.*', 'M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72L4.318 3.44A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72m-13.5 8.65h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z'],
        ['Housing', 'listings.index', 'listings.index', 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75'],
        ['Study', 'study.index', 'study.*', 'M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25'],
        ['My Plans', 'plans.index', 'plans.*', 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5'],
        ['Messages', 'messages.index', 'messages.*', 'M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z'],
        ['Clubs & Societies', 'events.index', 'events.index', 'M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z'],
        ['Venues', 'venues.index', 'venues.*', 'M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z'],
    ];
    $bottom = [
        ['My University', $navUser?->university ? route('communities.show', $navUser->university) : route('onboarding'), 'communities.*|onboarding', 'M4.26 10.154a4.5 4.5 0 0 1-.22-2.346c.425-2.755 2.348-4.76 5.09-5.072a6 6 0 0 1 5.37.63c1.046.684 1.62 1.776 1.62 2.94m-11.86 4.848A6 6 0 0 1 12 8.25c1.664 0 3.19.64 4.33 1.69m-2.16 11.77-1.64-1.64a.75.75 0 0 1 0-1.06l1.64-1.64a.75.75 0 0 1 1.06 0l1.64 1.64a.75.75 0 0 1 0 1.06l-1.64 1.64a.75.75 0 0 1-1.06 0Z'],
        ['Settings', route('profile.edit'), 'profile.*|account.*', 'm16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10'],
        ['Help & Support', route('help'), 'help', 'M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z'],
    ];

    $navigationItemState = function (string $label, string $route, string $pattern): array {
        $href = $label === 'Clubs & Societies'
            ? route('events.index', ['category' => 'Clubs & Societies'])
            : ($label === 'Events' ? route('events.index').'#upcoming'
            : ($label === 'Housing' ? route('listings.index', ['type' => 'housing']) : route($route)));

        $active = match (true) {
            $label === 'Home' => request()->routeIs('events.index') && ! request('category') && ! request('q') && ! request('month') && ! request('picks') && request('scope', 'campus') !== 'all',
            $label === 'Events' => request()->routeIs('events.*') && ! request()->routeIs('events.index') || (request()->routeIs('events.index') && request('scope') === 'all'),
            $label === 'Sell (Marketplace)' => request()->routeIs('listings.*') && request('type') !== 'housing',
            $label === 'Housing' => request()->routeIs('listings.*') && request('type') === 'housing',
            $label === 'Clubs & Societies' => request()->routeIs('events.index') && request('category') === 'Clubs & Societies',
            default => request()->routeIs($pattern),
        };

        return [$href, $active];
    };
@endphp
<div class="min-h-screen md:flex uni-glow-breathe" style="background: radial-gradient(1200px 600px at 50% -10%, #11504C 0%, #0B3D3A 45%, #08302E 100%); background-size:100% 100%;"
     x-data="{ sideCollapsed: localStorage.getItem('uni-side-collapsed') === '1', mmenu: false }"
     x-effect="document.body.classList.toggle('overflow-hidden', mmenu); document.documentElement.style.setProperty('--uni-side-w', document.querySelector('.uni-desktop-sidebar') ? (sideCollapsed ? '84px' : '250px') : '0px')"
     @keydown.escape.window="mmenu=false"
     @resize.window="if (window.innerWidth >= 768) { mmenu = false }">

    {{-- Desktop left column --}}
    @auth
    <aside class="uni-desktop-sidebar hidden md:flex md:flex-col md:fixed md:inset-y-0 z-40 border-r border-white/10 bg-[#00302B]/70 backdrop-blur px-3 overflow-hidden transition-[width] duration-200"
           :class="sideCollapsed ? 'md:w-[84px] lg:w-[84px]' : 'md:w-[250px] lg:w-[250px]'">
        <a href="{{ route('events.index') }}" class="uni-side-logo flex shrink-0 items-center gap-3 px-7" :class="sideCollapsed && 'justify-center px-0'">
            <span class="uni-side-logo-icon text-uni-gold leading-none">🎓</span>
            <span class="uni-side-logo-text font-extrabold tracking-tight" x-show="!sideCollapsed" x-cloak>UniLife</span>
        </a>

        {{-- Vertical nav --}}
        <nav class="uni-side-nav uni-no-scrollbar flex-1 flex flex-col overflow-y-auto">
            @foreach($side as [$label, $route, $pattern, $icon])
                @php [$href, $active] = $navigationItemState($label, $route, $pattern); @endphp
                <a href="{{ $href }}"
                   title="{{ $label }}"
                   class="uni-side-link flex items-center whitespace-nowrap transition duration-200 hover:translate-x-0.5 {{ $active ? 'bg-uni-gold text-[#142c24] font-bold shadow-[0_4px_14px_rgba(245,184,0,0.25)]' : 'text-[#f2fbf7] hover:bg-white/10' }}"
                   :class="sideCollapsed ? 'justify-center px-0' : 'gap-4 px-4'">
                    <svg class="w-7 h-7 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                    <span x-show="!sideCollapsed" x-cloak>{{ $label }}</span>
                </a>
            @endforeach

            <div class="uni-side-divider border-t border-[#468276]/60 mx-2"></div>

            @foreach($bottom as [$label, $href, $pattern, $icon])
                @php $active = request()->routeIs($pattern); @endphp
                <a href="{{ $href }}"
                   title="{{ $label }}"
                   class="uni-side-link flex items-center whitespace-nowrap transition duration-200 hover:translate-x-0.5 {{ $active ? 'bg-uni-gold text-[#142c24] font-bold shadow-[0_4px_14px_rgba(245,184,0,0.25)]' : 'text-[#f2fbf7] hover:bg-white/10' }}"
                   :class="sideCollapsed ? 'justify-center px-0' : 'gap-4 px-4'">
                    <svg class="w-7 h-7 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                    <span x-show="!sideCollapsed" x-cloak>{{ $label }}</span>
                </a>
            @endforeach
        </nav>

        {{-- Collapse toggle --}}
        <button type="button" :title="sideCollapsed ? 'Expand sidebar' : 'Collapse sidebar'" :aria-label="sideCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                @click="sideCollapsed = !sideCollapsed; localStorage.setItem('uni-side-collapsed', sideCollapsed ? '1' : '0')"
                class="uni-side-collapse relative z-10 mt-2 flex items-center rounded-[13px] transition"
                :class="sideCollapsed ? 'justify-center px-0 border border-uni-gold/70 bg-uni-gold text-[#142c24] shadow-lg hover:bg-uni-golddark' : 'gap-3 px-5 text-[#f2fbf7] hover:bg-white/10'">
            <svg class="w-6 h-6 shrink-0 transition-transform duration-200" :class="sideCollapsed && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.75 19.5 8.25 12l10.5-7.5"/></svg>
            <span x-show="!sideCollapsed" x-cloak>Collapse</span>
        </button>

        {{-- Campus art decoration --}}
        <div class="uni-art-sweep absolute bottom-0 left-0 w-full h-[170px] opacity-30 pointer-events-none"
             style="background:linear-gradient(transparent,#006154);clip-path:polygon(0 25%,12% 40%,26% 24%,40% 48%,58% 28%,73% 47%,100% 23%,100% 100%,0 100%)"></div>
    </aside>
    @endauth

    <div class="flex-1 min-w-0 flex flex-col transition-[margin] duration-200"
         @auth :class="sideCollapsed ? 'md:ml-[84px]' : 'md:ml-[250px]'" @endauth>

    {{-- Desktop topbar --}}
    <header class="hidden md:flex h-[72px] items-center gap-6 px-7 lg:px-10 bg-[#002B27]/50 border-b border-[#5ca292]/15">
        <form method="GET" action="{{ route('search') }}" class="uni-bloom flex-1 max-w-[815px] h-[46px] border border-[#347d70] bg-[#105b50]/55 rounded-full flex items-center gap-3.5 px-4 text-[#d9eee8] transition focus-within:ring-2 focus-within:ring-uni-gold/60 focus-within:border-uni-gold">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search for people, events, items or study materials..."
                   class="flex-1 bg-transparent border-0 text-[15px] text-white placeholder-[#d9eee8]/70 focus:ring-0 focus:outline-none p-0">
        </form>
        <div class="ml-auto flex items-center gap-5 text-white">
            <a href="{{ route('notifications.index') }}" class="relative hover:text-uni-gold transition">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                @if($navUser && $navUser->unreadNotifications()->count())
                    <span class="absolute -top-1 -right-1 min-w-4 h-4 px-0.5 rounded-full bg-uni-gold text-uni-tealdeep text-[10px] font-extrabold flex items-center justify-center ring-2 ring-[#002B27] uni-bell-badge">{{ $navUser->unreadNotifications()->count() > 9 ? '9+' : $navUser->unreadNotifications()->count() }}</span>
                @endif
            </a>
            <span class="h-[34px] border-l border-[#579083]"></span>
            <a href="{{ route('messages.index') }}" class="hover:text-uni-gold transition">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
            </a>
            <span class="h-[34px] border-l border-[#579083]"></span>
            <div class="relative" x-data="{open:false}" @click.outside="open=false">
                <button type="button" @click="open=!open" class="flex items-center gap-2.5">
                    <span class="w-[45px] h-[45px] rounded-full bg-[#d5ded6] overflow-hidden flex items-center justify-center text-uni-teal text-xs font-bold shrink-0 ring-2 ring-white/10 hover:ring-uni-gold/60 transition">
                        @if($navUser?->avatar)<img src="{{ Storage::url($navUser->avatar) }}" class="w-full h-full object-cover">@else{{ $navUser?->initials() }}@endif
                    </span>
                    <strong class="hidden lg:inline text-[17px] font-bold whitespace-nowrap">Hi, {{ $navUser ? explode(' ', trim($navUser->name))[0] : 'there' }} ⌄</strong>
                </button>
                <div x-show="open" x-transition.opacity.duration.150ms x-cloak
                     class="uni-pop absolute right-0 top-full mt-2 w-48 rounded-2xl bg-uni-tealdeep border border-white/10 ring-1 ring-white/10 shadow-2xl overflow-hidden py-1.5 z-50">
                    <a href="{{ route('people.show', $navUser->username ?: $navUser->id) }}" @click="open=false" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-white/85 hover:bg-white/10 hover:text-white transition hover:translate-x-0.5">
                        <svg class="w-4 h-4 text-uni-gold" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                        View profile
                    </a>
                    <a href="{{ route('profile.edit') }}" @click="open=false" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-white/85 hover:bg-white/10 hover:text-white transition hover:translate-x-0.5">
                        <svg class="w-4 h-4 text-uni-gold" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Z"/></svg>
                        Edit profile
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="w-full flex items-center gap-2.5 px-4 py-2.5 text-sm text-white/85 hover:bg-white/10 hover:text-white transition hover:translate-x-0.5 text-left">
                            <svg class="w-4 h-4 text-uni-gold" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                            Log out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    {{-- Top bar (mobile) --}}
    <header class="md:hidden sticky top-0 z-40 bg-uni-teal/90 backdrop-blur border-b border-white/10">
        <div class="max-w-5xl mx-auto px-4 pt-3 pb-2">
            <div class="flex items-center gap-3">
                <button type="button" @click="mmenu=!mmenu" aria-label="Menu"
                        class="p-2 -ml-2 text-uni-gold hover:text-white transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>
                <a href="{{ route('events.index') }}" class="flex items-center gap-2 shrink-0">
                    <span class="text-uni-gold text-2xl leading-none">🎓</span>
                    <span class="text-xl font-extrabold tracking-tight">UniLife</span>
                </a>
                <div class="flex-1"></div>
                <a href="{{ route('notifications.index') }}" class="relative p-2 text-uni-gold hover:text-white transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                    @if($navUser && $navUser->unreadNotifications()->count())
                        <span class="absolute top-1 right-1 w-2.5 h-2.5 rounded-full bg-uni-gold"></span>
                    @endif
                </a>
                <div class="relative" x-data="{open:false}" @click.outside="open=false">
                    <button type="button" @click="open=!open" class="w-8 h-8 rounded-full bg-uni-gold/20 border border-uni-gold/60 flex items-center justify-center text-uni-gold text-xs font-bold overflow-hidden ring-2 ring-white/10">
                        @if($navUser?->avatar)<img src="{{ Storage::url($navUser->avatar) }}" class="w-full h-full object-cover">@else{{ $navUser?->initials() }}@endif
                    </button>
                    <div x-show="open" x-transition.opacity.duration.150ms x-cloak
                         class="uni-pop absolute right-0 top-full mt-2 w-44 rounded-2xl bg-uni-tealdeep border border-white/10 shadow-2xl overflow-hidden py-1.5 z-50">
                        <a href="{{ route('people.show', $navUser->username ?: $navUser->id) }}" @click="open=false" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-white/85 hover:bg-white/10 hover:text-white transition hover:translate-x-0.5">
                            <svg class="w-4 h-4 text-uni-gold" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                            View profile
                        </a>
                        <a href="{{ route('profile.edit') }}" @click="open=false" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-white/85 hover:bg-white/10 hover:text-white transition hover:translate-x-0.5">
                            <svg class="w-4 h-4 text-uni-gold" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Z"/></svg>
                            Edit profile
                        </a>
                    </div>
                </div>
            </div>

            {{-- University selector --}}
            <div class="mt-2 relative" x-data="{open:false, q:'', empty:false}" @click.outside="open=false" @keydown.escape.window="open=false">
                <button type="button" @click="open=!open"
                        class="flex items-center gap-2 w-full bg-uni-teallight/70 border border-white/10 rounded-full px-4 py-2 text-sm text-white/90 hover:border-uni-gold/50 transition">
                    <svg class="w-4 h-4 text-uni-gold shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0z"/></svg>
                    <span class="truncate">{{ $navUser?->university?->name ?? 'All universities' }}</span>
                    <svg class="w-4 h-4 ml-auto text-white/50 transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                </button>
                <div x-show="open" x-transition.opacity.duration.150ms x-cloak
                     class="absolute left-0 right-0 top-full mt-2 z-50 rounded-2xl bg-uni-tealdeep border border-white/10 shadow-2xl overflow-hidden">
                    <div class="p-2 border-b border-white/10">
                        <input type="search" x-model="q" placeholder="Search universities…" class="w-full bg-white/5 border border-white/10 rounded-full px-3 py-1.5 text-sm text-white placeholder-white/40 focus:outline-none focus:border-uni-gold/50">
                    </div>
                    <div class="max-h-64 overflow-y-auto p-1.5" x-effect="empty = !!q && !{{ \Illuminate\Support\Js::from($layoutUniversities->pluck('name')->map(fn($n) => mb_strtolower($n))->values()) }}.some(n => n.includes(q.toLowerCase()))">
                        @foreach($layoutUniversities as $u)
                            <a href="{{ route('communities.show', $u) }}" @click="open=false"
                               data-name="{{ mb_strtolower($u->name) }}"
                               x-show="!q || $el.dataset.name.includes(q.toLowerCase())"
                               class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm text-white/80 hover:bg-white/10 hover:text-white transition {{ $navUser?->university_id === $u->id ? 'text-uni-gold' : '' }}">
                                <span class="truncate">{{ $u->name }}</span>
                                @if($navUser?->university_id === $u->id)
                                    <svg class="w-4 h-4 ml-auto shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                @endif
                            </a>
                        @endforeach
                        <div x-show="empty" class="px-3 py-2 text-sm text-white/40">No universities match.</div>
                    </div>
                </div>
            </div>

            {{-- Segmented nav --}}
            <nav class="mt-2 flex items-center gap-2 overflow-x-auto pb-1 -mx-1 px-1">
                @php
                    $seg = [
                        ['Events', 'events.index', 'events.*', 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5'],
                        ['People', 'people.index', 'people.*', 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
                        ['Study', 'study.index', 'study.*', 'M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25'],
                        ['Sell', 'listings.index', 'listings.*', 'M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72L4.318 3.44A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72m-13.5 8.65h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z'],
                        ['Housing', 'listings.index', 'listings.index', 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75'],
                        ['Venues', 'venues.index', 'venues.*', 'M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z'],
                    ];
                @endphp
                @foreach($seg as [$label, $route, $pattern, $icon])
                    @php
                        $active = $label === 'Housing'
                            ? request()->routeIs('listings.*') && request('type') === 'housing'
                            : request()->routeIs($pattern) && !($label === 'Sell' && request('type') === 'housing');
                        $href = $label === 'Housing' ? route('listings.index', ['type' => 'housing'])
                            : ($label === 'Events' ? route('events.index').'#upcoming' : route($route));
                    @endphp
                    <a href="{{ $href }}"
                       class="flex shrink-0 items-center gap-1.5 px-4 py-1.5 rounded-full text-sm font-semibold transition whitespace-nowrap
                              {{ $active ? 'uni-chip-sweep bg-uni-gold text-uni-tealdeep font-bold shadow-[0_4px_14px_rgba(245,184,0,0.25)]' : 'bg-white/5 text-white/80 hover:bg-white/10 border border-white/10' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </div>

    </header>

    <div x-show="mmenu" x-transition:enter="transition-opacity duration-150 ease-out motion-reduce:transition-none"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity duration-150 ease-out motion-reduce:transition-none"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         x-cloak
         class="uni-mobile-drawer fixed inset-0 z-[80] md:hidden" role="dialog" aria-modal="true" aria-label="Main navigation">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-[2px]" @click="mmenu=false"></div>
        <aside class="absolute inset-y-0 left-0 flex w-[min(320px,86vw)] flex-col border-r border-white/10 bg-[#00302B]/95 px-3 pt-[calc(.75rem+env(safe-area-inset-top))] pb-[calc(.75rem+env(safe-area-inset-bottom))] shadow-2xl backdrop-blur uni-drawer-panel"
               :class="mmenu ? 'translate-x-0' : '-translate-x-full'">
            <div class="flex h-14 shrink-0 items-center gap-3 border-b border-white/10 pb-3">
                <a href="{{ route('events.index') }}" class="flex items-center gap-2" @click="mmenu=false">
                    <span class="text-uni-gold text-3xl leading-none">🎓</span>
                    <span class="text-2xl font-extrabold tracking-tight">UniLife</span>
                </a>
                <button type="button" @click="mmenu=false" aria-label="Close menu"
                        class="ml-auto flex h-10 w-10 items-center justify-center rounded-full text-white/70 transition hover:bg-white/10 hover:text-white active:scale-95">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="uni-no-scrollbar mt-3 flex flex-1 flex-col gap-1 overflow-y-auto overscroll-contain">
                @foreach($side as [$label, $route, $pattern, $icon])
                    @php [$href, $active] = $navigationItemState($label, $route, $pattern); @endphp
                    <a href="{{ $href }}" @click="mmenu=false"
                       class="flex h-10 shrink-0 items-center gap-3 rounded-xl px-3 text-sm font-semibold transition active:scale-[.985] {{ $active ? 'bg-uni-gold text-[#142c24] font-bold shadow-[0_4px_14px_rgba(245,184,0,0.25)]' : 'text-[#f2fbf7] hover:bg-white/10' }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        <span class="truncate">{{ $label }}</span>
                    </a>
                @endforeach

                <div class="mx-2 my-2 border-t border-[#468276]/60"></div>

                @foreach($bottom as [$label, $href, $pattern, $icon])
                    @php $active = request()->routeIs($pattern); @endphp
                    <a href="{{ $href }}" @click="mmenu=false"
                       class="flex h-10 shrink-0 items-center gap-3 rounded-xl px-3 text-sm font-semibold transition active:scale-[.985] {{ $active ? 'bg-uni-gold text-[#142c24] font-bold shadow-[0_4px_14px_rgba(245,184,0,0.25)]' : 'text-[#f2fbf7] hover:bg-white/10' }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        <span class="truncate">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
        </aside>
    </div>

    {{-- Flash --}}
    @if(session('status') || session('error'))
        <div class="max-w-6xl mx-auto w-full px-4 mt-3 uni-flash" x-data="{show:true}" x-show="show" x-transition.opacity.duration.200ms x-init="setTimeout(()=>show=false,4000)">
            <div class="{{ session('error') ? 'bg-red-500/90' : 'bg-uni-gold text-uni-tealdeep' }} rounded-2xl px-4 py-2.5 text-sm font-semibold shadow-2xl ring-1 ring-white/10 backdrop-blur flex justify-between items-center">
                <span>{{ session('status') ?? session('error') }}</span>
                <button @click="show=false" class="opacity-60 hover:opacity-100" aria-label="Dismiss">✕</button>
            </div>
        </div>
    @endif

    {{-- Content --}}
    <main class="flex-1 w-full max-w-[1400px] mx-auto px-4 py-5 pb-[calc(6rem+env(safe-area-inset-bottom))] md:py-7 md:pb-10">
        {{-- Email verification nudge — soft gate like the app: browse freely, verify when you can --}}
        @auth
            @if(! auth()->user()->hasVerifiedEmail())
                <div class="mb-4 rounded-2xl border border-uni-gold/40 bg-uni-gold/10 px-4 py-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                    <p class="text-sm text-uni-cream flex-1 min-w-[220px]">
                        @if(session('status') === 'verification-link-sent')
                            Verification link re-sent to {{ auth()->user()->email }} — check your inbox (and spam folder).
                        @else
                            Verify your email — we sent a link to {{ auth()->user()->email }}. Check your inbox and spam folder.
                        @endif
                    </p>
                    <form method="POST" action="{{ route('verification.send') }}">
                        @csrf
                        <button type="submit" class="text-sm font-extrabold text-uni-gold hover:text-uni-golddark transition">Resend</button>
                    </form>
                </div>
            @endif
        @endauth
        {{ $slot }}
    </main>

    {{-- Bottom nav --}}
    <nav id="appbnav" class="fixed bottom-0 inset-x-0 z-40 bg-uni-teal/95 backdrop-blur border-t border-white/10 md:hidden pb-[env(safe-area-inset-bottom)]">
        <div class="grid grid-cols-5">
            @php
                $bnav = [
                    ['Home', 'events.index', 'events.*', 'm2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75'],
                    ['Study', 'study.index', 'study.*', 'M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25'],
                    ['Plans', 'plans.index', 'plans.*', 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5m-9-6h.008v.008H12v-.008ZM12 15h.008v.008H12V15Zm0 2.25h.008v.008H12v-.008ZM9.75 15h.008v.008H9.75V15Zm0 2.25h.008v.008H9.75v-.008ZM7.5 15h.008v.008H7.5V15Zm0 2.25h.008v.008H7.5v-.008Zm6.75-4.5h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V15Zm0 2.25h.008v.008h-.008v-.008Zm2.25-4.5h.008v.008H16.5v-.008Zm0 2.25h.008v.008H16.5V15Z'],
                    ['Chats', 'messages.index', 'messages.*', 'M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z'],
                    ['Profile', 'people.show', 'people.show|profile.*', 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z'],
                ];
            @endphp
            @foreach($bnav as [$label, $route, $pattern, $icon])
                @php
                    $active = request()->routeIs($pattern);
                    $href = $label === 'Profile' && $navUser ? route('people.show', $navUser->username ?: $navUser->id) : route($route);
                @endphp
                <a href="{{ $href }}" class="flex flex-col items-center gap-0.5 py-2 transition {{ $active ? 'text-uni-gold -translate-y-0.5' : 'text-white/60' }}">
                    <svg class="w-6 h-6 {{ $active ? '' : 'transition-transform group-active:scale-95' }}" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                    <span class="text-[10px] font-medium {{ $active ? 'text-uni-gold font-bold' : '' }}">{{ $label }}</span>
                </a>
            @endforeach
        </div>
    </nav>
    </div>{{-- /right column --}}
</div>

@include('partials.ui-extras')
@include('partials.cookie-consent')
</body>
</html>
