<x-app-layout>
    <x-slot:title>Events</x-slot:title>

    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-extrabold">
            {{ $scope === 'campus' ? 'Campus Events' : 'All Events' }}
            <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span>
        </h1>
        <a href="{{ route('events.create') }}" class="bg-uni-gold text-uni-tealdeep font-bold text-sm px-4 py-2 rounded-full hover:bg-uni-golddark transition shrink-0">+ Create Event</a>
    </div>

    <form method="GET" class="flex flex-wrap gap-2 mb-5">
        <input type="text" name="q" value="{{ $search }}" placeholder="Search events…"
               class="flex-1 min-w-[180px] bg-uni-cream text-uni-ink rounded-full px-4 py-2 text-sm placeholder-uni-ink/50 border-0 focus:ring-2 focus:ring-uni-gold">
        <select name="category" class="bg-uni-cream text-uni-ink rounded-full px-4 py-2 text-sm border-0">
            <option value="">All categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
            @endforeach
        </select>
        <select name="scope" class="bg-uni-cream text-uni-ink rounded-full px-4 py-2 text-sm border-0">
            <option value="campus" @selected($scope === 'campus')>My campus</option>
            <option value="all" @selected($scope === 'all')>All universities</option>
        </select>
        <button class="bg-uni-gold text-uni-tealdeep font-bold px-5 py-2 rounded-full text-sm">Go</button>
    </form>

    @if($stories->isNotEmpty())
        <div class="mb-5">
            <div class="flex items-center gap-3 overflow-x-auto pb-2">
                @foreach($stories as $st)
                    @php $mine = $st->user_id === auth()->id(); @endphp
                    <button type="button" class="storyopen shrink-0 flex flex-col items-center gap-1"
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
                            <span class="block w-full h-full rounded-full bg-uni-cream p-[2px] overflow-hidden relative">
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
                        <span class="text-[11px] font-semibold text-white/70">{{ $mine ? 'You' : explode(' ', $st->user?->name ?? '')[0] }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    @if($category)
        <div class="mb-4 text-sm text-white/70">
            Category: <span class="text-uni-gold font-semibold">{{ $category }}</span>
            <a href="{{ route('events.index') }}" class="ml-2 underline">clear</a>
        </div>
    @endif

    @php
        $monthBase = collect(request()->query())->except(['page', 'month'])->all();
        $monthHref = fn ($m) => route('events.index', array_merge($monthBase, ['month' => $m]));
    @endphp
    <div class="flex items-center gap-2 mb-5 bg-uni-cream/60 rounded-2xl px-4 py-2.5">
        @if($month)
            <a href="{{ $monthHref($prevMonth) }}" class="w-8 h-8 rounded-full bg-uni-cream text-uni-ink font-bold flex items-center justify-center hover:bg-uni-gold transition shrink-0" title="Previous month">‹</a>
            <span class="font-extrabold text-uni-ink">{{ $monthLabel }}</span>
            <a href="{{ $monthHref($nextMonth) }}" class="w-8 h-8 rounded-full bg-uni-cream text-uni-ink font-bold flex items-center justify-center hover:bg-uni-gold transition shrink-0" title="Next month">›</a>
            <a href="{{ route('events.index', $monthBase) }}" class="text-xs text-uni-ink/50 hover:text-uni-teal underline ml-1">all dates</a>
        @else
            <span class="text-sm text-uni-ink/50">Browse by month:</span>
        @endif
        <form method="GET" class="ml-auto flex items-center gap-2">
            @foreach($monthBase as $k => $v)
                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
            @endforeach
            <select name="month" onchange="this.form.submit()" class="bg-uni-cream text-uni-ink rounded-full px-3 py-1.5 text-sm border-0">
                <option value="">Any month</option>
                @foreach($monthOptions as $mo)
                    <option value="{{ $mo->format('Y-m') }}" @selected($month === $mo->format('Y-m'))>{{ $mo->format('F Y') }}</option>
                @endforeach
                @if($month && !$monthOptions->contains(fn ($mo) => $mo->format('Y-m') === $month))
                    <option value="{{ $month }}" selected>{{ $monthLabel }}</option>
                @endif
            </select>
            <button class="bg-uni-gold text-uni-tealdeep font-bold px-4 py-1.5 rounded-full text-sm">Go</button>
        </form>
    </div>

    @if($picks->isNotEmpty())
        <div class="mb-6">
            <div class="flex items-center justify-between mb-2">
                <h2 class="font-extrabold text-uni-gold">★ Editor's picks</h2>
                <a href="{{ route('events.index', ['picks' => 1]) }}" class="text-xs text-white/50 hover:text-uni-gold">view all</a>
            </div>
            <div class="flex gap-3 overflow-x-auto pb-2 -mx-1 px-1">
                @foreach($picks as $pick)
                    <a href="{{ route('events.show', $pick) }}" class="shrink-0 w-56 bg-uni-cream text-uni-ink rounded-2xl overflow-hidden shadow-lg hover:shadow-xl transition">
                        <div class="h-24 relative overflow-hidden">
                            @if($pick->cover_image)<img src="{{ $pick->coverUrl() }}" class="w-full h-full object-cover">@else<div class="w-full h-full bg-uni-teallight"></div>@endif
                            <span class="absolute top-1.5 left-1.5 bg-uni-gold text-uni-tealdeep text-[10px] font-bold px-2 py-0.5 rounded-full">★ Pick</span>
                        </div>
                        <div class="p-3">
                            <div class="font-bold text-sm leading-tight line-clamp-2">{{ $pick->title }}</div>
                            <div class="text-xs text-uni-ink/60 mt-1">{{ $pick->starts_at->format('D, j M · g:i A') }} · {{ $pick->venue }}</div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if($weekendEvents->isNotEmpty())
        <div class="mb-6 bg-uni-cream/10 border border-white/10 rounded-2xl p-4">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="font-extrabold text-uni-gold">🎯 This weekend — make your play</h2>
                    <p class="text-xs text-white/50">{{ $weekendEvents->first()->starts_at->format('D j') }}–{{ $weekendEvents->last()->starts_at->format('D j M') }} · tap “Add to weekend” to plan it</p>
                </div>
                <a href="{{ route('play.index') }}" class="text-xs font-bold text-uni-gold hover:underline shrink-0">My play →</a>
            </div>
            <div class="flex gap-3 overflow-x-auto pb-2 -mx-1 px-1">
                @foreach($weekendEvents as $we)
                    @php $inPlay = $playIds->contains($we->id); @endphp
                    <div class="shrink-0 w-52 bg-uni-cream text-uni-ink rounded-2xl overflow-hidden shadow-lg">
                        <a href="{{ route('events.show', $we) }}" class="block h-20 relative overflow-hidden">
                            @if($we->cover_image)<img src="{{ $we->coverUrl() }}" class="w-full h-full object-cover">@else<div class="w-full h-full bg-uni-teallight"></div>@endif
                            <span class="absolute bottom-1.5 left-1.5 bg-uni-tealdeep/85 text-uni-gold text-[10px] font-bold px-2 py-0.5 rounded-full">{{ $we->starts_at->format('D · g:i A') }}</span>
                        </a>
                        <div class="p-3">
                            <a href="{{ route('events.show', $we) }}" class="font-bold text-sm leading-tight line-clamp-2 hover:text-uni-teal">{{ $we->title }}</a>
                            <div class="text-xs text-uni-ink/60 mt-1">{{ $we->venue }}</div>
                            <form method="POST" action="{{ route('events.play', $we) }}" class="mt-2">
                                @csrf
                                <button class="w-full py-1.5 rounded-full text-xs font-bold transition {{ $inPlay ? 'bg-uni-teal text-uni-gold border border-uni-gold/40' : 'bg-uni-gold text-uni-tealdeep hover:bg-uni-golddark' }}">
                                    {{ $inPlay ? 'In my weekend' : 'Add to weekend' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        @forelse($events as $event)
            @php $st = $statuses[$event->id] ?? null; @endphp
            <div class="bg-uni-cream text-uni-ink rounded-2xl overflow-hidden shadow-lg">
                <a href="{{ route('events.show', $event) }}" class="block h-40 bg-uni-teallight relative overflow-hidden">
                    @if($event->cover_image)
                        <img src="{{ $event->coverUrl() }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-uni-gold/60">
                            <svg class="w-14 h-14" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                        </div>
                    @endif
                    <span class="absolute top-2 left-2 bg-uni-tealdeep/85 text-uni-gold text-[11px] font-bold px-2.5 py-1 rounded-full">{{ $event->category }}</span>
                    @if($event->is_editors_pick)<span class="absolute top-2 left-2 mt-7 bg-uni-gold text-uni-tealdeep text-[10px] font-bold px-2 py-0.5 rounded-full">★ Pick</span>@endif
                    @if($event->is_paid)
                        <span class="absolute top-2 right-2 bg-uni-gold text-uni-tealdeep text-[11px] font-bold px-2.5 py-1 rounded-full">KSh {{ number_format($event->price) }}</span>
                    @endif
                </a>
                <div class="p-4">
                    <a href="{{ route('events.show', $event) }}" class="font-extrabold text-lg leading-tight hover:text-uni-teal">{{ $event->title }}</a>
                    <div class="mt-1.5 space-y-1 text-sm text-uni-ink/70">
                        <div class="flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                            {{ $event->starts_at->format('D, j M · g:i A') }} · {{ $event->venue }}
                        </div>
                        <div class="flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                            {{ $event->attendees_count }} going · {{ $event->university?->displayName() }}
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2">
                        <form method="POST" action="{{ route('events.rsvp', $event) }}">
                            @csrf
                            <input type="hidden" name="type" value="going">
                            <button class="px-5 py-1.5 rounded-full text-sm font-bold transition {{ $st === 'going' ? 'bg-uni-teal text-uni-gold border border-uni-gold/40' : 'bg-uni-gold text-uni-tealdeep hover:bg-uni-golddark' }}">
                                {{ $st === 'going' ? '✓ Joined' : 'Join' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('events.rsvp', $event) }}">
                            @csrf
                            <input type="hidden" name="type" value="interested">
                            <button class="px-4 py-1.5 rounded-full text-sm font-semibold border transition {{ $st === 'interested' ? 'bg-uni-teal text-uni-gold border-uni-gold/40' : 'border-uni-ink/20 text-uni-ink/70 hover:border-uni-gold' }}">
                                Interested
                            </button>
                        </form>
                        <form method="POST" action="{{ route('events.save', $event) }}" class="ml-auto">
                            @csrf
                            <button class="p-1.5 text-uni-ink/50 hover:text-uni-golddark transition" title="Save for later">
                                <svg class="w-5 h-5" fill="{{ $st === 'saved' ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z"/></svg>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('events.play', $event) }}">
                            @csrf
                            <button class="p-1.5 transition {{ $playIds->contains($event->id) ? 'text-uni-teal' : 'text-uni-ink/50 hover:text-uni-teal' }}" title="{{ $playIds->contains($event->id) ? 'In my weekend' : 'Add to weekend' }}">
                                <svg class="w-5 h-5" fill="{{ $playIds->contains($event->id) ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-2 text-center py-16 text-white/60">
                <p class="text-lg font-semibold">No events yet</p>
                <p class="text-sm mt-1">Be the first to create one on your campus.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $events->links() }}</div>

    @include('partials.story-viewer')
</x-app-layout>
