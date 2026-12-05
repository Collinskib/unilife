<x-app-layout>
    <x-slot:title>{{ $venue->name }}</x-slot:title>

    <div class="mb-6">
        <a href="{{ route('venues.index') }}" class="text-xs text-white/50 hover:text-uni-gold">← Where should I go?</a>
        <h1 class="text-2xl font-extrabold mt-1">{{ $venue->name }} <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>
        <div class="text-sm text-white/60 mt-2">📍 {{ $venue->location ?: 'Kenya' }}@if($venue->university) · {{ $venue->university->displayName() }}@endif</div>
        @if($venue->description)<p class="text-sm text-white/70 mt-3 max-w-2xl">{{ $venue->description }}</p>@endif
        @if($venue->is_featured)<span class="inline-block mt-2 bg-uni-gold text-uni-tealdeep text-xs font-bold px-3 py-1 rounded-full">★ Featured venue</span>@endif
    </div>

    @if($venue->imageUrl())
        <div class="mb-6 rounded-2xl overflow-hidden h-56 md:h-72 bg-uni-teallight">
            <img src="{{ $venue->imageUrl() }}" class="w-full h-full object-cover" alt="{{ $venue->name }}">
        </div>
    @endif

    <h2 class="font-extrabold mb-3">Upcoming events here <span class="text-xs font-normal text-white/50">({{ $events->count() }})</span></h2>
    <div class="grid gap-4 md:grid-cols-2">
        @forelse($events as $event)
            @php $st = $statuses[$event->id] ?? null; $inPlay = $playIds->contains($event->id); @endphp
            <div class="bg-uni-cream text-uni-ink rounded-2xl overflow-hidden shadow-lg">
                <a href="{{ route('events.show', $event) }}" class="block h-36 bg-uni-teallight relative overflow-hidden">
                    @if($event->cover_image)
                        <img src="{{ $event->coverUrl() }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-uni-gold/60">
                            <svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                        </div>
                    @endif
                    <span class="absolute top-2 left-2 bg-uni-tealdeep/85 text-uni-gold text-[11px] font-bold px-2.5 py-1 rounded-full">{{ $event->category }}</span>
                    @if($event->is_editors_pick)<span class="absolute top-2 left-2 mt-7 bg-uni-gold text-uni-tealdeep text-[10px] font-bold px-2 py-0.5 rounded-full">★ Pick</span>@endif
                </a>
                <div class="p-4">
                    <a href="{{ route('events.show', $event) }}" class="font-extrabold leading-tight hover:text-uni-teal">{{ $event->title }}</a>
                    <div class="mt-1.5 text-sm text-uni-ink/70">
                        <div>{{ $event->starts_at->format('D, j M · g:i A') }}</div>
                        <div>{{ $event->attendees_count }} going · {{ $event->university?->displayName() }}</div>
                    </div>
                    <div class="mt-3 flex items-center gap-2">
                        <form method="POST" action="{{ route('events.rsvp', $event) }}">@csrf<input type="hidden" name="type" value="going">
                            <button class="px-4 py-1.5 rounded-full text-sm font-bold {{ $st === 'going' ? 'bg-uni-teal text-uni-gold border border-uni-gold/40' : 'bg-uni-gold text-uni-tealdeep hover:bg-uni-golddark' }}">{{ $st === 'going' ? '✓ Joined' : 'Join' }}</button>
                        </form>
                        <form method="POST" action="{{ route('events.play', $event) }}">@csrf
                            <button class="px-3 py-1.5 rounded-full text-sm font-bold border transition {{ $inPlay ? 'bg-uni-teal text-uni-gold border-uni-gold/40' : 'border-uni-ink/20 text-uni-ink/70 hover:border-uni-gold' }}" title="{{ $inPlay ? 'In my weekend' : 'Add to weekend' }}">
                                <svg class="w-4 h-4 inline -mt-0.5" fill="{{ $inPlay ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-2 text-center py-14 text-white/60">
                <p class="text-lg font-semibold">Nothing on here yet</p>
                <p class="text-sm mt-1">Check back soon — or <a href="{{ route('events.create') }}" class="text-uni-gold font-semibold underline">host an event at {{ $venue->name }}</a>.</p>
            </div>
        @endforelse
    </div>
</x-app-layout>
