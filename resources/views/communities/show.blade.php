<x-app-layout>
    <x-slot:title>{{ $university->name }}</x-slot:title>
    <div class="bg-uni-cream text-uni-ink rounded-2xl p-5 md:p-7">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-uni-teal text-uni-gold flex items-center justify-center font-extrabold text-xl">{{ $university->short_name ? mb_substr($university->short_name, 0, 4) : mb_substr($university->name, 0, 2) }}</div>
            <div>
                <h1 class="text-xl md:text-2xl font-extrabold">{{ $university->name }}</h1>
                <div class="text-sm text-uni-ink/60">{{ $university->county?->name }} County · {{ $university->students_count }} students · {{ $university->events_count }} events · {{ $university->listings_count }} listings</div>
            </div>
        </div>
    </div>
    <h2 class="font-extrabold mt-6 mb-3">Upcoming events</h2>
    <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-3">
        @forelse($events as $e)<a href="{{ route('events.show', $e) }}" class="bg-uni-cream text-uni-ink rounded-2xl p-4"><div class="font-bold text-sm">{{ $e->title }}</div><div class="text-xs text-uni-ink/60 mt-1">{{ $e->starts_at->format('D, j M · g:i A') }}</div></a>@empty<p class="text-white/60 text-sm col-span-3">No upcoming events.</p>@endforelse
    </div>
    <h2 class="font-extrabold mt-6 mb-3">Study groups</h2>
    <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-3">
        @forelse($groups as $g)<div class="bg-uni-cream text-uni-ink rounded-2xl p-4"><div class="font-bold text-sm">{{ $g->name }}</div><div class="text-xs text-uni-ink/60 mt-1">{{ $g->members_count }} members</div></div>@empty<p class="text-white/60 text-sm col-span-3">No study groups yet.</p>@endforelse
    </div>
    <h2 class="font-extrabold mt-6 mb-3">Students</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        @forelse($students as $s)
            <a href="{{ route('people.show', $s->username ?: $s->id) }}" class="bg-uni-cream text-uni-ink rounded-2xl p-3 text-center"><div class="w-12 h-12 mx-auto rounded-full bg-uni-teal text-uni-gold flex items-center justify-center font-bold overflow-hidden">@if($s->avatar)<img src="{{ Storage::url($s->avatar) }}" class="w-full h-full object-cover">@else{{ $s->initials() }}@endif</div><div class="font-bold text-xs mt-2 truncate">{{ $s->name }}</div><div class="text-[10px] text-uni-ink/60 truncate">{{ $s->course }}</div></a>
        @empty<p class="text-white/60 text-sm col-span-4">No students yet.</p>@endforelse
    </div>
    <h2 class="font-extrabold mt-6 mb-3">Marketplace</h2>
    <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-3">
        @forelse($listings as $l)<a href="{{ route('listings.show', $l) }}" class="bg-uni-cream text-uni-ink rounded-2xl p-4"><div class="font-bold text-sm">{{ $l->title }}</div><div class="text-sm text-uni-golddark font-bold mt-1">KSh {{ number_format($l->price) }}</div></a>@empty<p class="text-white/60 text-sm col-span-3">Nothing for sale.</p>@endforelse
    </div>
</x-app-layout>
