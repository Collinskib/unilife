<x-app-layout>
    <x-slot:title>{{ $university->name }}</x-slot:title>

    {{-- Cover banner --}}
    <div class="relative rounded-[20px] overflow-hidden mb-6 bg-gradient-to-br from-uni-tealdeep via-uni-teal to-uni-tealdeep ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
        <div class="absolute inset-0 opacity-20" style="background:radial-gradient(ellipse at 80% 20%, rgba(245,184,0,.5), transparent 55%),radial-gradient(ellipse at 15% 90%, rgba(245,184,0,.25), transparent 50%)"></div>
        <div class="relative p-6 md:p-8 flex items-center gap-5">
            <div class="w-16 h-16 md:w-20 md:h-20 rounded-3xl bg-uni-gold text-uni-tealdeep flex items-center justify-center font-extrabold text-2xl md:text-3xl shadow-lg shrink-0">
                {{ $university->short_name ? mb_substr($university->short_name, 0, 4) : mb_substr($university->name, 0, 2) }}
            </div>
            <div class="min-w-0">
                <h1 class="text-xl md:text-3xl font-extrabold text-white tracking-tight">{{ $university->name }}</h1>
                <div class="text-sm text-white/70 mt-1">{{ $university->county?->name }} County · {{ $university->students_count }} students · {{ $university->events_count }} events · {{ $university->listings_count }} listings</div>
            </div>
        </div>
        <svg class="absolute bottom-0 left-0 w-full text-uni-tealdeep/60" viewBox="0 0 1440 60" preserveAspectRatio="none" fill="currentColor"><path d="M0,40 C240,70 480,10 720,35 C960,60 1200,15 1440,45 L1440,60 L0,60 Z"/></svg>
    </div>

    <h2 class="font-extrabold mb-3 text-white tracking-tight">Upcoming events <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h2>
    <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-3 mb-7">
        @forelse($events as $e)<a href="{{ route('events.show', $e) }}" class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-4 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:-translate-y-1 hover:shadow-[0_14px_30px_rgba(0,43,37,0.45)] transition-all duration-300" style="--i:{{ $loop->index % 8 }}"><div class="font-bold text-sm">{{ $e->title }}</div><div class="text-xs text-uni-ink/60 mt-1">{{ $e->starts_at->format('D, j M · g:i A') }}</div></a>@empty<p class="uni-bob text-white/60 text-sm col-span-3">No upcoming events.</p>@endforelse
    </div>

    <h2 class="font-extrabold mb-3 text-white tracking-tight">Study groups <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h2>
    <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-3 mb-7">
        @forelse($groups as $g)<div class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-4 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:-translate-y-1 transition-all duration-300" style="--i:{{ $loop->index % 8 }}"><div class="font-bold text-sm">{{ $g->name }}</div><div class="text-xs text-uni-ink/60 mt-1">{{ $g->members_count }} members</div></div>@empty<p class="text-white/60 text-sm col-span-3">No study groups yet.</p>@endforelse
    </div>

    <h2 class="font-extrabold mb-3 text-white tracking-tight">Students <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-7">
        @forelse($students as $s)
            <a href="{{ route('people.show', $s->username ?: $s->id) }}" class="uni-reveal group bg-uni-cream text-uni-ink rounded-[20px] p-3 text-center ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:-translate-y-1 hover:shadow-[0_14px_30px_rgba(0,43,37,0.45)] transition-all duration-300" style="--i:{{ $loop->index % 8 }}">
                <div class="w-12 h-12 mx-auto rounded-full bg-uni-teal text-uni-gold flex items-center justify-center font-bold overflow-hidden ring-2 ring-uni-gold/40 ring-offset-2 ring-offset-uni-cream transition-all duration-300 group-hover:scale-105 group-hover:ring-uni-gold">@if($s->avatar)<img src="{{ Storage::url($s->avatar) }}" class="w-full h-full object-cover">@else{{ $s->initials() }}@endif</div>
                <div class="font-bold text-xs mt-2 truncate">{{ $s->name }}</div>
                <div class="text-[10px] text-uni-ink/60 truncate">{{ $s->course }}</div>
            </a>
        @empty<p class="text-white/60 text-sm col-span-4">No students yet.</p>@endforelse
    </div>

    <h2 class="font-extrabold mb-3 text-white tracking-tight">Marketplace <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h2>
    <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-3">
        @forelse($listings as $l)<a href="{{ route('listings.show', $l) }}" class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-4 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:-translate-y-1 transition-all duration-300" style="--i:{{ $loop->index % 8 }}"><div class="font-bold text-sm">{{ $l->title }}</div><div class="text-sm text-uni-golddark font-bold mt-1">KSh {{ number_format($l->price) }}</div></a>@empty<p class="text-white/60 text-sm col-span-3">Nothing for sale.</p>@endforelse
    </div>
</x-app-layout>
