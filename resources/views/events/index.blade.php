<x-app-layout>
    <x-slot:title>Home</x-slot:title>

    <div class="grid gap-5 items-start {{ $dashboard ? 'min-[1400px]:grid-cols-[minmax(0,1fr)_370px]' : '' }}">
        <div class="min-w-0 space-y-6">

            @if($dashboard)
                {{-- Hero --}}
                <div class="relative h-[190px] md:h-[213px] rounded-[23px] overflow-hidden flex items-start ring-1 ring-white/10" data-coach="hero" data-hero
                     style="background:linear-gradient(105deg,#007e69 0%,#006b5a 40%,#004e43 100%)">
                    <div class="absolute inset-y-0 right-0 w-[58%]" style="background:linear-gradient(90deg,#006858 0%,transparent 32%)"></div>
                    <div class="absolute inset-0" style="background:radial-gradient(600px 200px at 85% 110%,rgba(245,184,0,0.14),transparent 60%)"></div>
                    <div class="relative z-10 pt-6 md:pt-7 pl-5 md:pl-8 w-[58%] md:w-[48%]">
                        <h1 class="text-[26px] md:text-[34px] font-extrabold leading-[1.15] tracking-[-0.02em] drop-shadow-sm">Your Campus Life<br>in One App</h1>
                        <div class="w-[111px] h-2 bg-uni-gold rounded-full -rotate-3 my-4 shadow-[0_0_12px_rgba(245,184,0,0.45)] uni-hero-swoosh"></div>
                        <p class="text-sm md:text-lg text-white/90">Events · People · Sell · Study</p>
                    </div>
                    <img src="/images/dashboard/hero-students.webp" alt="University students" class="uni-hero-img absolute right-0 top-0 h-full w-[57%] object-cover opacity-95 md:opacity-100"
                         style="clip-path:ellipse(95% 105% at 78% 50%);object-position:center 38%">
                </div>

                {{-- Quick links --}}
                @php
                    $quick = [
                        ['Events', 'events.index', 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5'],
                        ['People', 'people.index', 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
                        ['Sell', 'listings.index', 'M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72L4.318 3.44A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72m-13.5 8.65h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z'],
                        ['Study', 'study.index', 'M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25'],
                    ];
                @endphp
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-5">
                    @foreach($quick as [$label, $route, $icon])
                        <a href="{{ $route === 'events.index' ? route('events.index').'#upcoming' : route($route) }}"
                           class="group h-[88px] md:h-[114px] rounded-[15px] md:rounded-[22px] border-[1.5px] border-[#4b9b8a] flex flex-col items-center justify-center gap-1 text-white no-underline
                                  bg-gradient-to-br from-[#006153] to-[#004a41] shadow-[inset_0_1px_0_#2b8272] hover:brightness-110 hover:shadow-[0_0_24px_rgba(245,184,0,0.15)] transition duration-300 ease-out">
                            <svg class="w-8 h-8 md:w-10 md:h-10 text-uni-gold transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                            <span class="text-sm md:text-lg font-extrabold">{{ $label }} <span class="inline-block transition-transform duration-300 group-hover:translate-x-0.5">›</span></span>
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Stories --}}
            @if($stories->isNotEmpty())
                <div class="bg-white/5 border border-white/10 rounded-[20px] px-4 py-3">
                    <div class="flex items-center gap-3 overflow-x-auto pb-1">
                        @foreach($stories as $st)
                            @php $mine = $st->user_id === auth()->id(); @endphp
                            <button type="button" class="storyopen shrink-0 flex flex-col items-center gap-1 transition-transform duration-200 hover:scale-105"
                                data-id="{{ $st->id }}"
                                data-media="{{ $st->mediaUrl() }}"
                                data-type="{{ $st->media_type }}"
                                data-views="{{ $st->views_count }}"
                                data-mine="{{ $mine ? 1 : 0 }}"
                                data-name="{{ $st->user?->name ?? '' }}"
                                data-viewurl="{{ route('stories.view', $st) }}"
                                data-viewersurl="{{ route('stories.viewers', $st) }}"
                                data-deleteurl="{{ route('stories.destroy', $st) }}">
                                <span class="w-14 h-14 rounded-full p-[3px] bg-gradient-to-tr from-uni-golddark via-uni-gold to-uni-teal">
                                    <span class="block w-full h-full rounded-full bg-uni-cream p-[2px] overflow-hidden relative ring-2 ring-white/5">
                                        @if($st->media_type === 'image')
                                            <img src="{{ $st->mediaUrl() }}" class="w-full h-full rounded-full object-cover" alt="">
                                        @elseif($st->user?->avatar)
                                            <img src="{{ Storage::url($st->user->avatar) }}" class="w-full h-full rounded-full object-cover" alt="">
                                        @else
                                            <span class="w-full h-full rounded-full bg-uni-teal text-uni-gold flex items-center justify-center text-[10px] font-bold">{{ $st->user?->initials() }}</span>
                                        @endif
                                        @if($st->media_type === 'video')<span class="absolute inset-0 flex items-center justify-center text-white text-sm drop-shadow">▶</span>@endif
                                    </span>
                                </span>
                                <span class="text-xs font-semibold text-white/80 tracking-wide">{{ $mine ? 'You' : explode(' ', $st->user?->name ?? '')[0] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Campus pulse --}}
            <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-[13px] font-semibold text-white/70">
                <span>🔥 <b class="text-uni-gold uni-count-num" data-count="{{ $pulseWeek }}">0</b> events this week</span>
                <span>👥 <b class="text-uni-gold uni-count-num" data-count="{{ $pulseActive }}">0</b> students active today</span>
                @if($pulseCats->isNotEmpty())
                    <span>🎉 Trending: <b class="text-uni-gold">{{ $pulseCats->take(3)->implode(' · ') }}</b></span>
                @endif
            </div>

            {{-- Section head --}}
            <div id="upcoming" class="flex items-end justify-between gap-3 scroll-mt-24">
                <div>
                    <h2 class="text-xl md:text-2xl font-extrabold tracking-[-0.02em]">
                        {{ $dashboard ? 'Upcoming Campus Events' : ($scope === 'campus' ? 'Campus Events' : 'All Events') }}
                    </h2>
                    <div class="w-11 h-1 bg-uni-gold rounded-full mt-1.5 shadow-[0_0_12px_rgba(245,184,0,0.4)] uni-draw"></div>
                </div>
                <div class="flex items-center gap-3">
                    @if($dashboard)
                        <a href="{{ route('events.index', ['scope' => 'all']) }}" class="text-sm font-bold text-uni-gold hover:underline">View all ›</a>
                    @endif
                    <a href="{{ route('events.create') }}" data-coach="create" class="bg-uni-gold text-uni-tealdeep font-bold text-sm px-4 py-2 rounded-full hover:bg-uni-golddark transition shrink-0 active:scale-95">+ Create Event</a>
                </div>
            </div>

            {{-- Filters --}}
            <form method="GET" data-coach="filters" class="uni-bloom flex flex-wrap gap-2 sticky top-3 z-30 bg-[#0B3D3A]/85 backdrop-blur-md rounded-2xl p-2 ring-1 ring-white/10 shadow-lg">
                <input type="text" name="q" value="{{ $search }}" placeholder="Search events…"
                       class="flex-1 min-w-[180px] bg-uni-cream text-uni-ink rounded-full px-4 py-2 text-sm placeholder-uni-ink/50 border-0 shadow-inner focus:ring-2 focus:ring-uni-gold focus:ring-offset-0">
                <select name="category" class="bg-uni-cream text-uni-ink rounded-full px-4 py-2 text-sm border-0 shadow-inner">
                    <option value="">All categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
                <select name="scope" class="bg-uni-cream text-uni-ink rounded-full px-4 py-2 text-sm border-0 shadow-inner">
                    <option value="campus" @selected($scope === 'campus')>My campus</option>
                    <option value="all" @selected($scope === 'all')>All universities</option>
                </select>
                <button class="bg-uni-gold text-uni-tealdeep font-bold px-5 py-2 rounded-full text-sm hover:bg-uni-golddark active:scale-95 transition">Go</button>
            </form>

            @if($category)
                <div class="text-sm text-white/70 -mt-2">
                    Category: <span class="text-uni-gold font-semibold">{{ $category }}</span>
                    <a href="{{ route('events.index') }}" class="ml-2 underline">clear</a>
                </div>
            @endif

            @php
                $monthBase = collect(request()->query())->except(['page', 'month'])->all();
                $monthHref = fn ($m) => route('events.index', array_merge($monthBase, ['month' => $m]));
            @endphp
            <div class="flex items-center gap-2 bg-white/5 border border-white/10 rounded-2xl px-4 py-2.5">
                @if($month)
                    <a href="{{ $monthHref($prevMonth) }}" class="w-8 h-8 rounded-full bg-uni-cream text-uni-ink font-bold flex items-center justify-center hover:bg-uni-gold shadow transition hover:scale-105 active:scale-95 duration-200 shrink-0" title="Previous month">‹</a>
                    <span class="font-extrabold text-white">{{ $monthLabel }}</span>
                    <a href="{{ $monthHref($nextMonth) }}" class="w-8 h-8 rounded-full bg-uni-cream text-uni-ink font-bold flex items-center justify-center hover:bg-uni-gold shadow transition hover:scale-105 active:scale-95 duration-200 shrink-0" title="Next month">›</a>
                    <a href="{{ route('events.index', $monthBase) }}" class="text-xs text-white/50 hover:text-uni-gold underline ml-1">all dates</a>
                @else
                    <span class="text-sm text-white/50">Browse by month:</span>
                @endif
                <form method="GET" class="ml-auto flex items-center gap-2">
                    @foreach($monthBase as $k => $v)
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endforeach
                    <select name="month" onchange="this.form.submit()" class="bg-uni-cream text-uni-ink rounded-full px-3 py-1.5 text-sm border-0 shadow-inner">
                        <option value="">Any month</option>
                        @foreach($monthOptions as $mo)
                            <option value="{{ $mo->format('Y-m') }}" @selected($month === $mo->format('Y-m'))>{{ $mo->format('F Y') }}</option>
                        @endforeach
                        @if($month && !$monthOptions->contains(fn ($mo) => $mo->format('Y-m') === $month))
                            <option value="{{ $month }}" selected>{{ $monthLabel }}</option>
                        @endif
                    </select>
                    <button class="bg-uni-gold text-uni-tealdeep font-bold px-4 py-1.5 rounded-full text-sm hover:bg-uni-golddark active:scale-95 transition">Go</button>
                </form>
            </div>

            @if($picks->isNotEmpty())
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="font-extrabold text-uni-gold">★ Editor's picks</h3>
                        <a href="{{ route('events.index', ['picks' => 1]) }}" class="text-xs text-white/50 hover:text-uni-gold">view all</a>
                    </div>
                    <div class="flex gap-3 overflow-x-auto pb-2 -mx-1 px-1">
                        @foreach($picks as $pick)
                            <a href="{{ route('events.show', $pick) }}" class="uni-reveal group shrink-0 w-56 bg-uni-cream text-uni-ink rounded-[18px] overflow-hidden ring-1 ring-black/5 shadow-[0_4px_14px_rgba(0,43,37,0.3)] hover:shadow-xl hover:-translate-y-1 transition-all duration-300 ease-out" style="--i:{{ $loop->index }}">
                                <div class="h-24 relative overflow-hidden">
                                    @if($pick->cover_image)<img src="{{ $pick->coverUrl() }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">@else<div class="w-full h-full bg-uni-teallight"></div>@endif
                                    <span class="absolute top-1.5 left-1.5 bg-uni-gold text-uni-tealdeep text-[10px] font-bold px-2 py-0.5 rounded-full backdrop-blur shadow-sm">★ Pick</span>
                                </div>
                                <div class="p-3">
                                    <div class="font-bold text-sm leading-snug line-clamp-2">{{ $pick->title }}</div>
                                    <div class="text-xs text-uni-ink/60 mt-1 leading-tight">{{ $pick->starts_at->format('D, j M · g:i A') }} · {{ $pick->venue }}</div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($weekendEvents->isNotEmpty())
                <div class="bg-white/5 border border-white/10 rounded-2xl p-4" data-coach="weekend">
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <h3 class="font-extrabold text-uni-gold">🎯 This weekend — make your play</h3>
                            <p class="text-xs text-white/50">{{ $weekendEvents->first()->starts_at->format('D j') }}–{{ $weekendEvents->last()->starts_at->format('D j M') }} · tap “Add to weekend” to plan it</p>
                        </div>
                        <a href="{{ route('play.index') }}" class="text-xs font-bold text-uni-gold hover:underline shrink-0">My play →</a>
                    </div>
                    @php $scrollWeekend = $weekendEvents->count() >= 4; @endphp
                    <div @class(['uni-marquee' => $scrollWeekend])>
                        <div @class(['uni-marquee-track pb-2 -mx-1 px-1 items-stretch' => $scrollWeekend, 'flex gap-3 overflow-x-auto pb-2 -mx-1 px-1 items-stretch' => ! $scrollWeekend])>
                            @foreach($scrollWeekend ? [0, 1] : [0] as $dup)
                                @foreach($weekendEvents as $we)
                                    @php $inPlay = $playIds->contains($we->id); @endphp
                                    <div class="uni-reveal group shrink-0 w-72 h-[292px] bg-uni-cream text-uni-ink rounded-[18px] overflow-hidden ring-1 ring-black/5 shadow-[0_6px_18px_rgba(0,43,37,0.3)] hover:shadow-xl hover:-translate-y-1 transition-all duration-300 ease-out flex flex-col" style="--i:{{ $loop->parent->index * 4 + $loop->index }}" @if($dup) aria-hidden="true" @endif>
                                        <a href="{{ route('events.show', $we) }}" class="block h-36 relative overflow-hidden shrink-0">
                                            @if($we->cover_image)<img src="{{ $we->coverUrl() }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">@else<div class="w-full h-full bg-gradient-to-br from-uni-teal to-uni-tealdeep"></div>@endif
                                            <span class="absolute bottom-2 left-2 bg-uni-tealdeep/85 backdrop-blur text-uni-gold text-[11px] font-bold px-2.5 py-1 rounded-full whitespace-nowrap">{{ $we->starts_at->format('D · g:i A') }}</span>
                                            <span class="absolute top-2 right-2 bg-uni-tealdeep/80 backdrop-blur text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full">👥 {{ $we->attendees_count }}</span>
                                        </a>
                                        <div class="p-4 flex-1 flex flex-col">
                                            <a href="{{ route('events.show', $we) }}" class="font-extrabold text-base leading-snug line-clamp-2 hover:text-uni-teal">{{ $we->title }}</a>
                                            <div class="text-[13px] text-uni-ink/60 mt-1 truncate">📍 {{ $we->venue }}</div>
                                            <form method="POST" action="{{ route('events.play', $we) }}" class="mt-auto pt-3">
                                                @csrf
                                                <button class="w-full py-2.5 rounded-full text-sm font-extrabold transition whitespace-nowrap active:scale-[0.98] duration-200 {{ $inPlay ? 'bg-uni-teal text-uni-gold border border-uni-gold/50' : 'bg-uni-gold text-uni-tealdeep hover:bg-uni-golddark shadow-[0_4px_14px_rgba(245,184,0,0.25)]' }}">
                                                    {{ $inPlay ? '✓ In my weekend' : '+ Add to weekend' }}
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                    @if($scrollWeekend)
                        <div class="uni-marquee-dots" id="uni-marquee-dots">
                            @foreach(range(0, min(7, $weekendEvents->count() * 2 - 1)) as $di)
                                <i @class(['on' => $di === 0])></i>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            {{-- Events grid --}}
            <div class="grid gap-3 sm:grid-cols-2" id="uni-events-grid" data-no-skel="{{ $dashboard ? '' : '1' }}">
                @forelse($events as $event)
                    @php $st = $statuses[$event->id] ?? null; @endphp
                    <article class="uni-reveal group bg-uni-cream text-uni-ink rounded-[18px] overflow-hidden ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35),inset_0_1px_0_rgba(255,255,255,0.4)] flex flex-row hover:shadow-[0_16px_34px_rgba(0,43,37,0.55)] hover:-translate-y-1 transition-all duration-300 ease-out min-h-[210px]" style="--i:{{ $loop->index % 12 }}">
                        <a href="{{ route('events.show', $event) }}" class="relative w-[42%] min-w-[130px] bg-gradient-to-br from-uni-teal via-uni-teallight to-uni-tealdeep overflow-hidden shrink-0">
                            @if($event->cover_image)
                                <img src="{{ $event->coverUrl() }}" class="absolute inset-0 w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">
                            @else
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <svg class="w-14 h-14 text-uni-gold/50" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                                </div>
                            @endif
                            <div class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-uni-tealdeep/70 to-transparent pointer-events-none"></div>
                            <div class="absolute inset-0 bg-gradient-to-t from-uni-tealdeep/95 via-uni-tealdeep/30 to-transparent opacity-0 group-hover:opacity-100 transition duration-300 flex items-end p-3 pointer-events-none">
                                <div class="text-white text-[11px] font-bold leading-tight">
                                    <div class="truncate">📍 {{ $event->venue }}</div>
                                    <div class="text-uni-gold">👥 {{ $event->attendees_count }} going · {{ $event->starts_at->format('D g:i A') }}</div>
                                </div>
                            </div>
                            @php $catHue = hexdec(substr(md5($event->category), 0, 6)) % 360; @endphp
                            <span class="absolute left-2.5 top-2.5 z-10 bg-uni-gold text-uni-tealdeep text-[10px] font-extrabold px-2.5 py-1 rounded-full shadow-sm tracking-wide uppercase" style="box-shadow:0 0 0 1.5px hsl({{ $catHue }},75%,55%,.6),0 2px 8px rgba(0,0,0,.12)">{{ $event->category }}</span>
                            @if($event->is_editors_pick)
                                <span class="absolute left-2.5 top-9 z-10 bg-uni-tealdeep text-uni-gold text-[10px] font-bold px-2 py-0.5 rounded-full border border-uni-gold/40">★ Pick</span>
                            @endif
                            @if($event->attendees_count >= 10)
                                <span class="absolute right-2 top-{{ $event->is_paid ? '9' : '2' }} z-10 bg-gradient-to-r from-orange-500 to-red-500 text-white text-[9px] font-extrabold px-2 py-1 rounded-full shadow">🔥 Trending</span>
                            @endif
                            @if($event->is_paid)
                                <span class="absolute right-2 top-2 z-10 bg-uni-tealdeep/85 text-uni-gold text-[11px] font-bold px-2 py-1 rounded-full">KSh {{ number_format($event->price) }}</span>
                            @endif
                            <span class="absolute right-2 bottom-2 z-10 bg-uni-tealdeep/80 backdrop-blur text-white text-[11px] font-extrabold px-2.5 py-1 rounded-full">👥 {{ $event->attendees_count }} going</span>
                            <form method="POST" action="{{ route('events.save', $event) }}" class="absolute left-2 bottom-2 z-10">
                                @csrf
                                <button class="p-1.5 transition drop-shadow" title="{{ $st === 'saved' ? 'Saved — tap to remove' : 'Save for later' }}">
                                    <svg class="w-6 h-6" fill="{{ $st === 'saved' ? '#F5B800' : 'none' }}" stroke="#fff" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z"/></svg>
                                </button>
                            </form>
                        </a>
                        <div class="flex-1 min-w-0 p-5 flex flex-col gap-1.5">
                            <a href="{{ route('events.show', $event) }}" class="font-extrabold text-xl leading-snug line-clamp-2 hover:text-uni-teal">{{ $event->title }}</a>
                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-[13px] font-semibold text-uni-ink/65">
                                <span class="truncate">🗓 {{ $event->starts_at->format('D, j M · g:i A') }}</span>
                                @if($event->starts_at->isFuture())
                                    @php $dd = (int) ceil(now()->diffInDays($event->starts_at)); @endphp
                                    <span class="uni-count">⏱ {{ $dd === 0 ? 'Today' : ($dd === 1 ? 'Tomorrow' : 'in '.$dd.'d') }}</span>
                                @endif
                                <span class="truncate">📍 {{ $event->venue }}</span>
                                @if($event->university)<span class="truncate">🏛️ {{ $event->university->displayName() }}</span>@endif
                            </div>
                            <div class="mt-auto pt-3 flex items-center gap-2">
                                <form method="POST" action="{{ route('events.rsvp', $event) }}" class="flex-1">
                                    @csrf
                                    <input type="hidden" name="type" value="going">
                                    <button class="w-full h-10 rounded-full text-sm font-extrabold transition active:scale-[0.97] duration-200 {{ $st === 'going' ? 'bg-uni-teal text-uni-gold border border-uni-gold/50' : 'bg-uni-gold text-uni-tealdeep hover:bg-uni-golddark shadow' }}">
                                        {{ $st === 'going' ? '✓ Going' : 'Join ›' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('events.rsvp', $event) }}">
                                    @csrf
                                    <input type="hidden" name="type" value="interested">
                                    <button class="h-10 px-4 rounded-full text-xs font-bold border transition active:scale-[0.97] duration-200 {{ $st === 'interested' ? 'bg-uni-teal text-uni-gold border-uni-gold/40' : 'border-uni-ink/20 text-uni-ink/60 hover:border-uni-gold' }}">
                                        Interested
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('events.play', $event) }}">
                                    @csrf
                                    <button class="h-10 w-10 rounded-full flex items-center justify-center transition active:scale-[0.93] duration-200 {{ $playIds->contains($event->id) ? 'bg-uni-teal text-uni-gold' : 'border border-uni-ink/15 text-uni-ink/40 hover:text-uni-teal hover:border-uni-teal' }}" title="{{ $playIds->contains($event->id) ? 'In my weekend' : 'Add to weekend' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5M8.25 9.75h.008v.008H8.25V9.75Zm0 2.25h.008v.008H8.25V12Zm0 2.25h.008v.008H8.25v-.008Zm2.25-4.5h.008v.008H10.5V9.75Zm0 2.25h.008v.008H10.5V12Zm0 2.25h.008v.008H10.5v-.008Zm2.25-4.5h.008v.008h-.008V9.75Zm0 2.25h.008v.008h-.008V12Zm0 2.25h.008v.008h-.008v-.008Z"/></svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full text-center py-16 text-white/60">
                        <svg class="uni-bob w-20 h-20 mx-auto mb-4 text-uni-gold/40" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24">
                            <rect x="3" y="5" width="18" height="16" rx="3"/><path stroke-linecap="round" d="M3 10h18M8 3v4M16 3v4M9 15l2 2 4-4"/>
                        </svg>
                        <p class="text-lg font-semibold">No events yet</p>
                        <p class="text-sm mt-1">Be the first to create one on your campus.</p>
                        <a href="{{ route('events.create') }}" class="inline-block mt-4 bg-uni-gold text-uni-tealdeep font-bold text-sm px-5 py-2 rounded-full hover:bg-uni-golddark transition">+ Create Event</a>
                    </div>
                @endforelse
            </div>

            <div>{{ $events->links() }}</div>

            {{-- People you may know --}}
            @if($dashboard && $suggestions->isNotEmpty())
                <section>
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <h2 class="text-xl md:text-2xl font-extrabold tracking-[-0.02em]">People You May Know</h2>
                            <div class="w-11 h-1 bg-uni-gold rounded-full mt-1.5 shadow-[0_0_12px_rgba(245,184,0,0.4)] uni-draw"></div>
                        </div>
                        <a href="{{ route('people.index') }}" class="text-sm font-bold text-uni-gold hover:underline">View all ›</a>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 mt-3">
                        @foreach($suggestions as $p)
                            <article class="uni-reveal group bg-uni-cream text-uni-ink rounded-[18px] p-2.5 flex items-center gap-3 min-h-[120px] ring-1 ring-black/5 shadow-[0_4px_14px_rgba(0,43,37,0.3),inset_0_1px_0_rgba(255,255,255,0.4)] hover:shadow-[0_10px_24px_rgba(0,43,37,0.45)] hover:-translate-y-1 transition-all duration-300 ease-out" style="--i:{{ $loop->index }}">
                                <a href="{{ route('people.show', $p->username ?: $p->id) }}" class="relative w-[68px] h-[68px] rounded-full bg-gradient-to-br from-uni-teal to-uni-tealdeep text-uni-gold flex items-center justify-center font-bold text-xl shrink-0 overflow-visible ring-[3px] ring-uni-gold/50 group-hover:ring-uni-gold group-hover:shadow-[0_0_16px_rgba(245,184,0,0.4)] group-hover:scale-105 transition-all duration-300">
                                    <span class="w-full h-full rounded-full overflow-hidden flex items-center justify-center">
                                        @if($p->avatar)<img src="{{ Storage::url($p->avatar) }}" class="w-full h-full object-cover">@else{{ $p->initials() }}@endif
                                    </span>
                                    @if($p->last_seen_at?->gt(now()->subMinutes(15)))<span class="uni-presence online"></span>@elseif($p->last_seen_at?->gt(now()->subDay()))<span class="uni-presence today"></span>@endif
                                </a>
                                <div class="flex-1 min-w-0">
                                    <a href="{{ route('people.show', $p->username ?: $p->id) }}" class="font-extrabold text-[15px] leading-tight tracking-tight truncate block hover:text-uni-teal">{{ $p->name }}@if($p->is_verified) <span class="text-uni-golddark">✓</span>@endif</a>
                                    <p class="text-xs leading-tight text-uni-ink/65 mt-0.5 truncate">
                                        {{ $p->course }} · {{ $p->university?->displayName() }}{{ $p->year_of_study ? ' · Year '.$p->year_of_study : '' }}
                                    </p>
                                    <form method="POST" action="{{ route('people.follow', $p) }}" class="mt-2">
                                        @csrf
                                        <button class="px-4 h-8 rounded-full text-xs font-extrabold transition active:scale-95 duration-200 {{ $followingIds->has($p->id) ? 'bg-uni-teal text-uni-gold border border-uni-gold/50' : 'bg-uni-gold text-uni-tealdeep hover:bg-uni-golddark shadow' }}">
                                            {{ $followingIds->has($p->id) ? 'Following' : '♡ Follow' }}
                                        </button>
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        {{-- Right rail --}}
        @if($dashboard)
            <aside class="uni-rail grid gap-5 sm:grid-cols-2 min-[1400px]:grid-cols-1 min-[1400px]:sticky min-[1400px]:top-6 self-start">
                {{-- My University --}}
                <section class="border border-[#2f7e70] bg-gradient-to-br from-[#005448]/95 to-[#04382f]/95 rounded-[20px] px-4 py-3.5 shadow-[inset_0_1px_0_#267b6b,0_8px_24px_rgba(0,43,37,0.3)] ring-1 ring-white/10">
                    <h2 class="flex items-center gap-3 text-lg font-extrabold tracking-tight mb-2.5">
                        <svg class="w-6 h-6 text-uni-gold" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.154a4.5 4.5 0 0 1-.22-2.346c.425-2.755 2.348-4.76 5.09-5.072a6 6 0 0 1 5.37.63c1.046.684 1.62 1.776 1.62 2.94m-11.86 4.848A6 6 0 0 1 12 8.25c1.664 0 3.19.64 4.33 1.69m-2.16 11.77-1.64-1.64a.75.75 0 0 1 0-1.06l1.64-1.64a.75.75 0 0 1 1.06 0l1.64 1.64a.75.75 0 0 1 0 1.06l-1.64 1.64a.75.75 0 0 1-1.06 0Z"/></svg>
                        My University
                    </h2>
                    <div class="relative" x-data="{open:false}" @click.outside="open=false">
                        <button type="button" @click="open=!open"
                                class="w-full h-11 bg-[#0c6255] rounded-full flex items-center justify-between px-6 text-[15px] font-semibold hover:bg-[#0d6b5c] transition">
                            <span class="truncate">{{ auth()->user()->university?->displayName() ?? 'All universities' }}</span>
                            <span class="text-white/60">⌄</span>
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                             class="uni-pop absolute left-0 right-0 top-full mt-2 z-40 rounded-2xl bg-uni-tealdeep border border-white/10 shadow-2xl overflow-hidden max-h-64 overflow-y-auto">
                            @foreach($universities as $u)
                                <a href="{{ route('communities.show', $u) }}" class="block px-4 py-2.5 text-sm text-white/80 hover:bg-white/10 hover:text-white {{ auth()->user()->university_id === $u->id ? 'text-uni-gold' : '' }}">{{ $u->name }}</a>
                            @endforeach
                        </div>
                    </div>
                </section>

                {{-- My Plans --}}
                <section class="border border-[#2f7e70] bg-gradient-to-br from-[#005448]/95 to-[#04382f]/95 rounded-[20px] px-4 py-3.5 shadow-[inset_0_1px_0_#267b6b,0_8px_24px_rgba(0,43,37,0.3)] ring-1 ring-white/10">
                    <h2 class="flex items-center gap-3 text-lg font-extrabold tracking-tight mb-1">
                        <svg class="w-6 h-6 text-uni-gold" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                        My Plans
                    </h2>
                    <a href="{{ route('plans.index') }}" class="flex items-center gap-3.5 h-11 border-b border-[#357e70] text-[15px] hover:text-uni-gold transition">
                        <svg class="w-5 h-5 text-uni-gold" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                        {{ $planCounts['going'] }} {{ Str::plural('event', $planCounts['going']) }} joined
                        <span class="ml-auto text-xl text-uni-gold/70">›</span>
                    </a>
                    <a href="{{ route('plans.index') }}" class="flex items-center gap-3.5 h-11 border-b border-[#357e70] text-[15px] hover:text-uni-gold transition">
                        <svg class="w-5 h-5 text-uni-gold" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z"/></svg>
                        {{ $planCounts['saved'] }} saved {{ Str::plural('event', $planCounts['saved']) }}
                        <span class="ml-auto text-xl text-uni-gold/70">›</span>
                    </a>
                    <a href="{{ route('plans.index') }}" class="flex items-center gap-3.5 h-11 border-b border-[#357e70] text-[15px] hover:text-uni-gold transition">
                        <svg class="w-5 h-5 text-uni-gold" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                        {{ $planCounts['groups'] }} study {{ Str::plural('group', $planCounts['groups']) }}
                        <span class="ml-auto text-xl text-uni-gold/70">›</span>
                    </a>
                    @if($planCounts['savedListings'] > 0)
                        <a href="{{ route('plans.index') }}" class="flex items-center gap-3.5 h-11 text-[15px] hover:text-uni-gold transition">
                            <svg class="w-5 h-5 text-uni-gold" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349"/></svg>
                            {{ $planCounts['savedListings'] }} saved {{ Str::plural('listing', $planCounts['savedListings']) }}
                            <span class="ml-auto text-xl text-uni-gold/70">›</span>
                        </a>
                    @endif
                    {{-- 7-day mini calendar --}}
                    @php $eventDays = $events->getCollection()->pluck('starts_at')->map(fn ($d) => $d->format('Y-m-d'))->flip(); @endphp
                    <div class="mt-3 pt-3 border-t border-[#357e70]">
                        <div class="text-[10px] font-extrabold uppercase tracking-widest text-white/50 mb-2">Your week at a glance</div>
                        <div class="grid grid-cols-7 gap-1">
                            @foreach(range(0, 6) as $i)
                                @php $d = now()->addDays($i); $hasDay = $eventDays->has($d->format('Y-m-d')); @endphp
                                <div class="flex flex-col items-center gap-0.5 py-1.5 rounded-xl {{ $d->isToday() ? 'bg-uni-gold/15 ring-1 ring-uni-gold/50' : '' }}" title="{{ $d->format('D j M') }}{{ $hasDay ? ' — events' : '' }}">
                                    <span class="text-[9px] font-extrabold uppercase {{ $d->isToday() ? 'text-uni-gold' : 'text-white/45' }}">{{ $d->format('D') }}</span>
                                    <span class="text-xs font-extrabold {{ $d->isToday() ? 'text-uni-gold' : 'text-white/80' }}">{{ $d->format('j') }}</span>
                                    <span class="w-1.5 h-1.5 rounded-full {{ $hasDay ? 'bg-uni-gold shadow-[0_0_6px_rgba(245,184,0,0.7)]' : 'bg-white/15' }}"></span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                {{-- Campus Marketplace --}}
                @if($marketListings->isNotEmpty())
                    <section class="border border-[#2f7e70] bg-gradient-to-br from-[#005448]/95 to-[#04382f]/95 rounded-[20px] px-3.5 py-3 shadow-[inset_0_1px_0_#267b6b,0_8px_24px_rgba(0,43,37,0.3)] ring-1 ring-white/10">
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="flex items-center gap-3 text-lg font-extrabold tracking-tight">
                                <svg class="w-6 h-6 text-uni-gold" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/></svg>
                                Campus Marketplace
                            </h2>
                            <a href="{{ route('listings.index') }}" class="text-sm font-bold text-uni-gold hover:underline">View All</a>
                        </div>
                        <div class="grid grid-cols-3 gap-2.5">
                            @foreach($marketListings as $l)
                                <a href="{{ route('listings.show', $l) }}" class="group block bg-uni-cream text-uni-ink rounded-xl overflow-hidden ring-1 ring-black/5 text-center pb-2 min-w-0 shadow hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 ease-out">
                                    <span class="relative block h-[110px] bg-gradient-to-br from-uni-teal to-uni-tealdeep overflow-hidden">
                                        @if($l->firstImage())<img src="{{ $l->imageUrl($l->firstImage()) }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">@endif
                                        <b class="absolute left-1.5 bottom-1.5 bg-uni-gold text-uni-tealdeep text-[11px] font-extrabold px-2 py-0.5 rounded-full shadow backdrop-blur">KSh {{ number_format($l->price) }}{{ $l->priceSuffix() }}</b>
                                    </span>
                                    <strong class="block text-[13px] font-bold mt-1.5 px-1 line-clamp-2 leading-tight">{{ $l->title }}</strong>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Club banner --}}
                <a href="{{ route('events.index', ['category' => 'Clubs & Societies']) }}"
                   class="group min-h-[120px] border border-[#398d7d] rounded-[20px] bg-gradient-to-br from-[#006153] to-[#00483f] flex items-center px-4 py-4 gap-3.5 hover:brightness-110 hover:ring-2 hover:ring-uni-gold/40 transition duration-300 ease-out">
                    <span class="text-5xl">🎓</span>
                    <span>
                        <span class="block text-lg font-extrabold tracking-tight mb-1">Join a Club or Society</span>
                        <span class="block text-sm text-white/80 leading-snug">Sports, Tech, Debate,<br>Entrepreneurship and more.</span>
                    </span>
                    <span class="ml-auto flex-none w-9 h-9 rounded-full bg-uni-gold text-uni-tealdeep grid place-items-center text-xl font-extrabold transition duration-300 group-hover:bg-uni-golddark">›</span>
                </a>
            </aside>
        @endif
    </div>

    {{-- FAB --}}
    <button type="button" class="uni-fab" data-menu="uni-fab-menu" aria-label="Quick actions">＋</button>
    <div class="uni-fab-menu" id="uni-fab-menu">
        <a href="{{ route('events.create') }}">🎉 Create event</a>
        <a href="{{ route('venues.index') }}">📍 Where should I go?</a>
        <a href="{{ route('play.index') }}">🗺️ My play</a>
    </div>

    @include('partials.story-viewer')
</x-app-layout>
