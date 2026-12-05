<x-app-layout>
    <x-slot:title>Where should I go?</x-slot:title>

    <div class="mb-6">
        <h1 class="text-2xl font-extrabold">Where should I go? <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>
        <p class="text-sm text-white/60 mt-2">Featured spots across Kenya — see what's on and plan your night out.</p>
    </div>

    @if($featured->isNotEmpty())
        <h2 class="font-extrabold text-uni-gold mb-3">★ Featured venues</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
            @foreach($featured as $v)
                <a href="{{ route('venues.show', $v) }}" class="bg-uni-cream text-uni-ink rounded-2xl shadow-lg hover:shadow-xl hover:-translate-y-0.5 transition block overflow-hidden">
                    @if($v->imageUrl())
                        <img src="{{ $v->imageUrl() }}" class="h-36 w-full object-cover" alt="{{ $v->name }}" loading="lazy">
                    @else
                        <div class="h-36 bg-uni-teallight flex items-center justify-center"><span class="w-14 h-14 rounded-2xl bg-uni-teal text-uni-gold font-extrabold text-2xl flex items-center justify-center">{{ strtoupper(substr($v->name, 0, 1)) }}</span></div>
                    @endif
                    <div class="p-5">
                        <div class="font-extrabold leading-tight">{{ $v->name }}</div>
                        <div class="text-xs text-uni-ink/60 mt-1">📍 {{ $v->location ?: 'Kenya' }}</div>
                        @if($v->description)<p class="text-xs text-uni-ink/60 mt-2 line-clamp-2">{{ $v->description }}</p>@endif
                        <div class="mt-3 text-xs font-bold text-uni-teal">{{ $v->upcoming_events_count }} upcoming event{{ $v->upcoming_events_count === 1 ? '' : 's' }} →</div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif

    <h2 class="font-extrabold mb-3">All venues</h2>
    <div class="bg-uni-cream text-uni-ink rounded-2xl divide-y divide-uni-ink/10">
        @forelse($venues as $v)
            <a href="{{ route('venues.show', $v) }}" class="flex items-center gap-4 px-5 py-4 hover:bg-uni-gold/10 transition">
                @if($v->imageUrl())
                    <img src="{{ $v->imageUrl() }}" class="w-12 h-12 rounded-xl object-cover shrink-0" alt="" loading="lazy">
                @else
                    <div class="w-10 h-10 rounded-xl bg-uni-teallight text-uni-tealdeep font-extrabold flex items-center justify-center shrink-0">{{ strtoupper(substr($v->name, 0, 1)) }}</div>
                @endif
                <div class="flex-1 min-w-0">
                    <div class="font-bold text-sm truncate">{{ $v->name }}</div>
                    <div class="text-xs text-uni-ink/60">{{ $v->location ?: 'Kenya' }}@if($v->university) · {{ $v->university->displayName() }}@endif</div>
                </div>
                <div class="text-xs font-bold text-uni-teal shrink-0">{{ $v->upcoming_events_count }} event{{ $v->upcoming_events_count === 1 ? '' : 's' }}</div>
            </a>
        @empty
            <p class="px-5 py-8 text-sm text-uni-ink/50 text-center">No venues listed yet.</p>
        @endforelse
    </div>
</x-app-layout>
