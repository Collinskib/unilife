<x-app-layout>
    <x-slot:title>My Plans</x-slot:title>
    <h1 class="text-2xl font-extrabold mb-5">My Plans <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>
    <div class="grid md:grid-cols-2 gap-4">
        <div class="bg-uni-cream text-uni-ink rounded-2xl p-5">
            <h2 class="font-extrabold mb-3">📅 Going to</h2>
            @forelse($goingEvents as $e)
                <a href="{{ route('events.show', $e) }}" class="block py-2.5 border-b border-uni-ink/10 last:border-0 hover:text-uni-teal"><div class="font-bold text-sm">{{ $e->title }}</div><div class="text-xs text-uni-ink/60">{{ $e->starts_at->format('D, j M · g:i A') }} · {{ $e->venue }}</div></a>
            @empty<p class="text-sm text-uni-ink/50">Nothing on your calendar. <a href="{{ route('events.index') }}" class="text-uni-teal font-semibold underline">Browse events</a></p>@endforelse
        </div>
        <div class="bg-uni-cream text-uni-ink rounded-2xl p-5">
            <h2 class="font-extrabold mb-3">🔖 Saved events</h2>
            @forelse($savedEvents as $e)
                <a href="{{ route('events.show', $e) }}" class="block py-2.5 border-b border-uni-ink/10 last:border-0 hover:text-uni-teal"><div class="font-bold text-sm">{{ $e->title }}</div><div class="text-xs text-uni-ink/60">{{ $e->starts_at->format('D, j M · g:i A') }} · {{ $e->venue }}</div></a>
            @empty<p class="text-sm text-uni-ink/50">No saved events.</p>@endforelse
        </div>
        <div class="bg-uni-cream text-uni-ink rounded-2xl p-5">
            <h2 class="font-extrabold mb-3">🎪 Events I created</h2>
            @forelse($myEvents as $e)
                <a href="{{ route('events.show', $e) }}" class="block py-2.5 border-b border-uni-ink/10 last:border-0 hover:text-uni-teal"><div class="font-bold text-sm">{{ $e->title }}</div><div class="text-xs text-uni-ink/60">{{ $e->starts_at->format('D, j M') }} · {{ $e->status }}</div></a>
            @empty<p class="text-sm text-uni-ink/50">You haven't created any events yet.</p>@endforelse
        </div>
        <div class="bg-uni-cream text-uni-ink rounded-2xl p-5">
            <h2 class="font-extrabold mb-3">🎯 Make your play</h2>
            @forelse($playEvents as $e)
                <a href="{{ route('events.show', $e) }}" class="block py-2.5 border-b border-uni-ink/10 last:border-0 hover:text-uni-teal"><div class="font-bold text-sm">{{ $e->title }}</div><div class="text-xs text-uni-ink/60">{{ $e->starts_at->format('D, j M · g:i A') }} · {{ $e->venue }}</div></a>
            @empty<p class="text-sm text-uni-ink/50">No plays planned. <a href="{{ route('events.index') }}" class="text-uni-teal font-semibold underline">Tap “Add to weekend” on any event</a> or <a href="{{ route('play.index') }}" class="text-uni-teal font-semibold underline">open Make your play</a>.</p>@endforelse
            @if($playEvents->isNotEmpty())<a href="{{ route('play.index') }}" class="inline-block mt-2 text-xs font-bold text-uni-teal hover:underline">View full play →</a>@endif
        </div>
        <div class="bg-uni-cream text-uni-ink rounded-2xl p-5">
            <h2 class="font-extrabold mb-3">📚 My study groups</h2>
            @forelse($studyGroups as $g)
                <div class="py-2.5 border-b border-uni-ink/10 last:border-0"><div class="font-bold text-sm">{{ $g->name }}</div><div class="text-xs text-uni-ink/60">{{ $g->members_count }} members</div></div>
            @empty<p class="text-sm text-uni-ink/50">No study groups yet. <a href="{{ route('study.index') }}" class="text-uni-teal font-semibold underline">Find one</a></p>@endforelse
        </div>
        <div class="bg-uni-cream text-uni-ink rounded-2xl p-5">
            <h2 class="font-extrabold mb-3">❤️ Saved listings</h2>
            @forelse($savedListings as $l)
                <a href="{{ route('listings.show', $l) }}" class="block py-2.5 border-b border-uni-ink/10 last:border-0 hover:text-uni-teal"><div class="font-bold text-sm">{{ $l->title }}</div><div class="text-xs text-uni-golddark font-bold">KSh {{ number_format($l->price) }}</div></a>
            @empty<p class="text-sm text-uni-ink/50">No saved listings.</p>@endforelse
        </div>
        <div class="bg-uni-cream text-uni-ink rounded-2xl p-5">
            <h2 class="font-extrabold mb-3">🕓 Past events</h2>
            @forelse($pastEvents as $e)
                <a href="{{ route('events.show', $e) }}" class="block py-2.5 border-b border-uni-ink/10 last:border-0"><div class="font-bold text-sm">{{ $e->title }}</div><div class="text-xs text-uni-ink/60">{{ $e->starts_at->format('D, j M Y') }}</div></a>
            @empty<p class="text-sm text-uni-ink/50">No past events.</p>@endforelse
        </div>
    </div>
</x-app-layout>
