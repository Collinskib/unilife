<x-app-layout>
    <x-slot:title>Where should I go?</x-slot:title>

    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-white tracking-tight">Where should I go? <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>
        <p class="text-sm text-white/60 mt-2">Featured spots across Kenya — see what's on and plan your night out.</p>
    </div>

    @if($featured->isNotEmpty())
        <h2 class="font-extrabold text-uni-gold mb-3">★ Featured venues</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
            @foreach($featured as $v)
                <a href="{{ route('venues.show', $v) }}" class="uni-reveal group bg-uni-cream text-uni-ink rounded-[20px] ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:shadow-[0_16px_34px_rgba(0,43,37,0.5)] hover:-translate-y-1 transition-all duration-300 block overflow-hidden" style="--i:{{ $loop->index % 8 }}">
                    <div class="relative h-36">
                        @if($v->imageUrl())
                            <img src="{{ $v->imageUrl() }}" class="absolute inset-0 w-full h-full object-cover transition-transform duration-500 group-hover:scale-110" alt="{{ $v->name }}" loading="lazy">
                        @else
                            <div class="absolute inset-0 bg-uni-teallight flex items-center justify-center"><span class="w-14 h-14 rounded-2xl bg-uni-teal text-uni-gold font-extrabold text-2xl flex items-center justify-center">{{ strtoupper(substr($v->name, 0, 1)) }}</span></div>
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
                        <span class="absolute top-2 right-2 bg-uni-gold text-uni-tealdeep text-[10px] font-black px-2.5 py-1 rounded-full shadow-md">🎟️ {{ $v->upcoming_events_count }} event{{ $v->upcoming_events_count === 1 ? '' : 's' }}</span>
                        <div class="absolute bottom-0 left-0 right-0 p-4">
                            <div class="font-extrabold text-white leading-tight drop-shadow">{{ $v->name }}</div>
                            <div class="text-xs text-white/70 mt-0.5">📍 {{ $v->location ?: 'Kenya' }}</div>
                        </div>
                    </div>
                    @if($v->description)<p class="px-4 pt-3 text-xs text-uni-ink/60 line-clamp-2">{{ $v->description }}</p>@endif
                    <div class="p-4 pt-2 text-xs font-bold text-uni-teal">What's on →</div>
                </a>
            @endforeach
        </div>
    @endif

    <h2 class="font-extrabold mb-3 text-white tracking-tight">All venues <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h2>
    <div class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] divide-y divide-uni-ink/10 overflow-hidden">
        @forelse($venues as $v)
            <a href="{{ route('venues.show', $v) }}" class="flex items-center gap-4 px-5 py-4 hover:bg-uni-gold/10 transition-colors">
                @if($v->imageUrl())
                    <img src="{{ $v->imageUrl() }}" class="w-12 h-12 rounded-2xl object-cover shrink-0 ring-1 ring-black/10" alt="" loading="lazy">
                @else
                    <div class="w-12 h-12 rounded-2xl bg-uni-teal text-uni-gold font-extrabold flex items-center justify-center shrink-0">{{ strtoupper(substr($v->name, 0, 1)) }}</div>
                @endif
                <div class="flex-1 min-w-0">
                    <div class="font-bold text-sm truncate">{{ $v->name }}</div>
                    <div class="text-xs text-uni-ink/60">{{ $v->location ?: 'Kenya' }}@if($v->university) · {{ $v->university->displayName() }}@endif</div>
                </div>
                <span class="text-[11px] font-bold text-uni-teal bg-uni-teal/10 rounded-full px-2.5 py-1 shrink-0">{{ $v->upcoming_events_count }} event{{ $v->upcoming_events_count === 1 ? '' : 's' }}</span>
            </a>
        @empty
            <p class="px-5 py-8 text-sm text-uni-ink/50 text-center">No venues listed yet.</p>
        @endforelse
    </div>
</x-app-layout>
