<x-app-layout>
    <x-slot:title>{{ $venue->name }}</x-slot:title>

    <div class="mb-6">
        <a href="{{ route('venues.index') }}" class="text-xs text-white/50 hover:text-uni-gold">← Where should I go?</a>
        <h1 class="text-2xl font-extrabold text-white tracking-tight mt-1">{{ $venue->name }} <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>
        <div class="text-sm text-white/60 mt-2 flex flex-wrap items-center gap-2">
            <span>📍 {{ $venue->location ?: 'Kenya' }}@if($venue->university) · {{ $venue->university->displayName() }}@endif</span>
            @if($venue->location)
                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($venue->name.' '.$venue->location.' '.($venue->university?->name ?? '')) }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-1 bg-uni-teal text-uni-gold text-[11px] font-bold px-3 py-1 rounded-full hover:bg-uni-tealdeep transition-colors">
                    🗺️ Map view
                </a>
            @endif
        </div>
        @if($venue->description)<p class="text-sm text-white/70 mt-3 max-w-2xl">{{ $venue->description }}</p>@endif
        @if($venue->is_featured)<span class="inline-block mt-2 bg-uni-gold text-uni-tealdeep text-xs font-bold px-3 py-1 rounded-full">★ Featured venue</span>@endif
    </div>

    @if($venue->imageUrl())
        <div class="mb-6 rounded-[20px] overflow-hidden h-56 md:h-72 bg-uni-teallight ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
            <img src="{{ $venue->imageUrl() }}" class="w-full h-full object-cover" alt="{{ $venue->name }}">
        </div>
    @endif

    <h2 class="font-extrabold mb-3 text-white tracking-tight">Upcoming events here <span class="text-xs font-normal text-white/50">({{ $events->count() }})</span> <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h2>
    <div class="grid gap-4 md:grid-cols-2">
        @forelse($events as $event)
            @php $st = $statuses[$event->id] ?? null; $inPlay = $playIds->contains($event->id); $saved = $st === 'saved'; @endphp
            <div class="uni-reveal group bg-uni-cream text-uni-ink rounded-[20px] overflow-hidden ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:shadow-[0_16px_34px_rgba(0,43,37,0.5)] hover:-translate-y-1 transition-all duration-300" style="--i:{{ $loop->index % 8 }}">
                <a href="{{ route('events.show', $event) }}" class="block h-36 bg-uni-teallight relative overflow-hidden">
                    @if($event->cover_image)
                        <img src="{{ $event->coverUrl() }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-uni-gold/60">
                            <svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                        </div>
                    @endif
                    <span class="absolute top-2 left-2 bg-uni-tealdeep/85 text-uni-gold text-[11px] font-bold px-2.5 py-1 rounded-full">{{ $event->category }}</span>
                    @if($event->is_editors_pick)<span class="absolute top-2 left-2 mt-7 bg-uni-gold text-uni-tealdeep text-[10px] font-bold px-2 py-0.5 rounded-full">★ Pick</span>@endif
                    <form method="POST" action="{{ route('events.save', $event) }}" class="absolute top-2 right-2">
                        @csrf
                        <button class="w-8 h-8 rounded-full bg-white/90 shadow flex items-center justify-center text-uni-ink/50 hover:text-uni-golddark transition" aria-label="{{ $saved ? 'Remove from saved' : 'Save for later' }}" data-tooltip="{{ $saved ? 'Remove from saved' : 'Save for later' }}"><svg class="w-4 h-4" fill="{{ $saved ? '#F5B800' : 'none' }}" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z"/></svg></button>
                    </form>
                </a>
                <div class="p-4">
                    <a href="{{ route('events.show', $event) }}" class="font-extrabold leading-tight hover:text-uni-teal">{{ $event->title }}</a>
                    <div class="mt-1.5 text-sm text-uni-ink/70">
                        <div>{{ $event->starts_at->format('D, j M · g:i A') }}</div>
                        <div>{{ $event->attendees_count }} going · {{ $event->university?->displayName() }}</div>
                    </div>
                    <div class="mt-3 flex items-center gap-2">
                        <form method="POST" action="{{ route('events.rsvp', $event) }}">@csrf<input type="hidden" name="type" value="going">
                            <button class="px-4 py-1.5 rounded-full text-sm font-bold transition {{ $st === 'going' ? 'bg-uni-teal text-uni-gold border border-uni-gold/40' : 'bg-uni-gold text-uni-tealdeep hover:bg-uni-golddark' }}">{{ $st === 'going' ? '✓ Joined' : 'Join' }}</button>
                        </form>
                        <form method="POST" action="{{ route('events.play', $event) }}">@csrf
                            <button class="px-3 py-1.5 rounded-full text-sm font-bold border transition {{ $inPlay ? 'bg-uni-teal text-uni-gold border-uni-gold/40' : 'border-uni-ink/20 text-uni-ink/70 hover:border-uni-gold' }}" aria-label="{{ $inPlay ? 'In my weekend' : 'Add to weekend' }}" data-tooltip="{{ $inPlay ? 'In my weekend' : 'Add to weekend' }}">
                                <svg class="w-4 h-4 inline -mt-0.5" fill="{{ $inPlay ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-2 uni-bob text-center py-14 text-white/60">
                <svg class="w-16 h-16 mx-auto mb-3 text-uni-gold/40" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                <p class="text-lg font-semibold">Nothing on here yet</p>
                <p class="text-sm mt-1">Check back soon — or <a href="{{ route('events.create') }}" class="text-uni-gold font-semibold underline">host an event at {{ $venue->name }}</a>.</p>
            </div>
        @endforelse
    </div>
</x-app-layout>
