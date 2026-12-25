<x-app-layout>
    <x-slot:title>My Plans</x-slot:title>
    <h1 class="text-2xl font-extrabold tracking-tight mb-5">My Plans <span class="block w-12 h-1.5 bg-uni-gold rounded-full mt-1.5 shadow-[0_0_12px_rgba(245,184,0,0.4)] uni-draw"></span></h1>

    @php
        $cards = [
            ['title' => '📅 Going to', 'accent' => '#10B981', 'ghost' => '1', 'count' => $goingEvents->count(), 'empty' => 'Nothing on your calendar.', 'emptyLinks' => [[route('events.index'), 'Browse events']], 'items' => $goingEvents->map(fn ($e) => [$e->title, $e->starts_at->format('D, j M · g:i A').' · '.$e->venue, route('events.show', $e), null])],
            ['title' => '🔖 Saved events', 'accent' => '#F5B800', 'ghost' => '2', 'count' => $savedEvents->count(), 'empty' => 'No saved events.', 'items' => $savedEvents->map(fn ($e) => [$e->title, $e->starts_at->format('D, j M · g:i A').' · '.$e->venue, route('events.show', $e), null])],
            ['title' => '🎪 Events I created', 'accent' => '#0B3D3A', 'ghost' => '3', 'count' => $myEvents->count(), 'empty' => "You haven't created any events yet.", 'items' => $myEvents->map(fn ($e) => [$e->title, $e->starts_at->format('D, j M').' · '.$e->displayStatus(), route('events.show', $e), null])],
            ['title' => '🎯 Make your play', 'accent' => '#F97316', 'ghost' => '4', 'count' => $playEvents->count(), 'empty' => 'No plays planned.', 'emptyLinks' => [[route('events.index'), 'Browse events'], [route('play.index'), 'open Make your play']], 'items' => $playEvents->map(fn ($e) => [$e->title, $e->starts_at->format('D, j M · g:i A').' · '.$e->venue, route('events.show', $e), null]), 'footer' => $playEvents->isNotEmpty() ? [route('play.index'), 'View full play →'] : null],
            ['title' => '📚 My study groups', 'accent' => '#6366F1', 'ghost' => '5', 'count' => $studyGroups->count(), 'empty' => 'No study groups yet.', 'emptyLinks' => [[route('study.index'), 'Find one']], 'items' => $studyGroups->map(fn ($g) => [$g->name, $g->members_count.' members', null, null])],
            ['title' => '❤️ Saved listings', 'accent' => '#EC4899', 'ghost' => '6', 'count' => $savedListings->count(), 'empty' => 'No saved listings.', 'items' => $savedListings->map(fn ($l) => [$l->title, 'KSh '.number_format($l->price), route('listings.show', $l), 'text-uni-golddark font-bold'])],
            ['title' => '🕓 Past events', 'accent' => '#94A3B8', 'ghost' => '7', 'count' => $pastEvents->count(), 'empty' => 'No past events.', 'items' => $pastEvents->map(fn ($e) => [$e->title, $e->starts_at->format('D, j M Y'), route('events.show', $e), null])],
        ];
    @endphp

    <div class="grid md:grid-cols-2 gap-4">
        @foreach($cards as $ci => $c)
            <div class="uni-reveal uni-card relative overflow-hidden p-5 border-l-4" style="--i:{{ $ci }};border-left-color:{{ $c['accent'] }}">
                <span class="absolute -bottom-4 -right-2 text-6xl font-black text-uni-ink/[0.06] select-none pointer-events-none">{{ $c['ghost'] }}</span>
                <div class="flex items-center gap-2 mb-3">
                    <h2 class="font-extrabold">{{ $c['title'] }}</h2>
                    <span class="ml-auto text-[11px] font-extrabold bg-uni-ink/[0.07] text-uni-ink/70 rounded-full px-2.5 py-0.5">{{ $c['count'] }}</span>
                </div>
                @forelse($c['items'] as $it)
                    @if($it[2])
                        <a href="{{ $it[2] }}" class="block py-2.5 border-b border-uni-ink/10 last:border-0 hover:text-uni-teal transition"><div class="font-bold text-sm">{{ $it[0] }}</div><div class="text-xs text-uni-ink/70 {{ $it[3] ?? '' }}">{{ $it[1] }}</div></a>
                    @else
                        <div class="py-2.5 border-b border-uni-ink/10 last:border-0"><div class="font-bold text-sm">{{ $it[0] }}</div><div class="text-xs text-uni-ink/70">{{ $it[1] }}</div></div>
                    @endif
                @empty
                    <p class="text-sm text-uni-ink/50">{{ $c['empty'] }}
                        @foreach($c['emptyLinks'] ?? [] as [$el, $lbl]) <a href="{{ $el }}" class="text-uni-teal font-semibold underline">{{ $lbl }}</a>@if(! $loop->last) or @endif @endforeach
                    </p>
                @endforelse
                @if($c['footer'] ?? null)<a href="{{ $c['footer'][0] }}" class="inline-block mt-2 text-xs font-bold text-uni-teal hover:underline">{{ $c['footer'][1] }}</a>@endif
            </div>
        @endforeach
    </div>
</x-app-layout>
