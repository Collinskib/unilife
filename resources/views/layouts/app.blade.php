<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'UniLife') }}</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="64x64" href="/favicon.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-uni-tealdeep text-white min-h-screen">
@php $navUser = auth()->user(); @endphp
<div class="min-h-screen flex flex-col" style="background: radial-gradient(1200px 600px at 50% -10%, #11504C 0%, #0B3D3A 45%, #08302E 100%);">
    {{-- Top bar --}}
    <header class="sticky top-0 z-40 bg-uni-teal/90 backdrop-blur border-b border-white/10">
        <div class="max-w-5xl mx-auto px-4 pt-3 pb-2">
            <div class="flex items-center gap-3">
                <a href="{{ route('events.index') }}" class="flex items-center gap-2 shrink-0">
                    <svg class="w-8 h-8 text-uni-gold" viewBox="0 0 24 24" fill="currentColor"><path d="M12 3 1.5 8.25 12 13.5l8.25-4.125v5.25H22.5V8.25L12 3zM5 13.5V18c0 1.66 3.13 3 7 3s7-1.34 7-3v-4.5l-7 3.5-7-3.5z"/></svg>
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
                    <button type="button" @click="open=!open" class="w-8 h-8 rounded-full bg-uni-gold/20 border border-uni-gold/60 flex items-center justify-center text-uni-gold text-xs font-bold overflow-hidden">
                        @if($navUser?->avatar)<img src="{{ Storage::url($navUser->avatar) }}" class="w-full h-full object-cover">@else{{ $navUser?->initials() }}@endif
                    </button>
                    <div x-show="open" x-transition.opacity.duration.150ms x-cloak
                         class="absolute right-0 top-full mt-2 w-44 rounded-2xl bg-uni-tealdeep border border-white/10 shadow-2xl overflow-hidden py-1.5 z-50">
                        <a href="{{ route('people.show', $navUser->username ?: $navUser->id) }}" @click="open=false" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-white/85 hover:bg-white/10 hover:text-white transition">
                            <svg class="w-4 h-4 text-uni-gold" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                            View profile
                        </a>
                        <a href="{{ route('profile.edit') }}" @click="open=false" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-white/85 hover:bg-white/10 hover:text-white transition">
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
                        ['Venues', 'venues.index', 'venues.*', 'M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z'],
                    ];
                @endphp
                @foreach($seg as [$label, $route, $pattern, $icon])
                    @php $active = request()->routeIs($pattern); @endphp
                    <a href="{{ route($route) }}"
                       class="flex items-center gap-1.5 px-4 py-1.5 rounded-full text-sm font-semibold transition whitespace-nowrap
                              {{ $active ? 'bg-uni-gold text-uni-tealdeep' : 'bg-white/5 text-white/80 hover:bg-white/10 border border-white/10' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </div>
    </header>

    {{-- Flash --}}
    @if(session('status') || session('error'))
        <div class="max-w-5xl mx-auto w-full px-4 mt-3" x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,4000)">
            <div class="{{ session('error') ? 'bg-red-500/90' : 'bg-uni-gold text-uni-tealdeep' }} rounded-xl px-4 py-2.5 text-sm font-semibold shadow-lg flex justify-between items-center">
                <span>{{ session('status') ?? session('error') }}</span>
                <button @click="show=false" class="opacity-60 hover:opacity-100">✕</button>
            </div>
        </div>
    @endif

    {{-- Content --}}
    <main class="flex-1 w-full max-w-5xl mx-auto px-4 py-5 pb-24 md:pb-10">
        {{ $slot }}
    </main>

    {{-- Bottom nav --}}
    <nav class="fixed bottom-0 inset-x-0 z-40 bg-uni-teal/95 backdrop-blur border-t border-white/10 md:hidden">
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
                <a href="{{ $href }}" class="flex flex-col items-center gap-0.5 py-2 {{ $active ? 'text-uni-gold' : 'text-white/60' }}">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                    <span class="text-[10px] font-medium">{{ $label }}</span>
                </a>
            @endforeach
        </div>
    </nav>
</div>
</body>
</html>
