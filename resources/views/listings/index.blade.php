<x-app-layout>
    <x-slot:title>{{ $types[$type] }}</x-slot:title>
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-extrabold text-white tracking-tight">{{ $types[$type] }} <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>
        <a href="{{ route('listings.create', ['type' => $type]) }}" class="bg-uni-gold text-uni-tealdeep font-bold text-sm px-4 py-2 rounded-full hover:bg-uni-golddark transition shrink-0">{{ $type === 'product' ? '+ List an Item' : ($type === 'service' ? '+ Offer a Service' : '+ Post Housing') }}</a>
    </div>

    <div class="flex overflow-x-auto max-w-full bg-white/5 border border-white/10 rounded-full p-1 mb-5 gap-1">
        @foreach($types as $t => $label)
            <a href="{{ route('listings.index', ['type' => $t]) }}" class="shrink-0 whitespace-nowrap px-4 py-1.5 rounded-full text-sm font-bold transition {{ $type === $t ? 'bg-uni-gold text-uni-tealdeep shadow-sm' : 'text-white/60 hover:text-white' }}">{{ $label }}</a>
        @endforeach
    </div>

    <form method="GET" class="mb-5">
        <input type="hidden" name="type" value="{{ $type }}">
        <div class="flex gap-2 mb-2">
            <input type="text" name="q" value="{{ $filters['search'] }}" placeholder="{{ $type === 'housing' ? 'Search housing…' : ($type === 'service' ? 'Search services…' : 'Search products & services…') }}" class="flex-1 bg-uni-cream text-uni-ink rounded-full px-4 py-2.5 text-sm placeholder-uni-ink/50 border-0 focus:ring-2 focus:ring-uni-gold">
            <button class="bg-uni-gold text-uni-tealdeep font-bold px-5 rounded-full text-sm">Search</button>
        </div>
        <div class="flex flex-wrap gap-2">
            <select name="category" onchange="this.form.submit()" class="bg-uni-cream text-uni-ink rounded-full px-3 py-1.5 text-xs border-0">
                <option value="">All categories</option>
                @foreach($categories as $cat)<option @selected($filters['category']===$cat)>{{ $cat }}</option>@endforeach
            </select>
            <select name="university_id" onchange="this.form.submit()" class="bg-uni-cream text-uni-ink rounded-full px-3 py-1.5 text-xs border-0">
                <option value="">All universities</option>
                @foreach($universities as $u)<option value="{{ $u->id }}" @selected($filters['universityId']==$u->id)>{{ $u->short_name ?: $u->name }}</option>@endforeach
            </select>
            <input type="number" name="max_price" value="{{ $filters['maxPrice'] }}" placeholder="Max KSh" class="bg-uni-cream text-uni-ink rounded-full px-3 py-1.5 text-xs border-0 w-28">
            <select name="scope" onchange="this.form.submit()" class="bg-uni-cream text-uni-ink rounded-full px-3 py-1.5 text-xs border-0">
                <option value="campus" @selected($filters['scope']==='campus')>Show: my campus</option>
                <option value="all" @selected($filters['scope']==='all')>Show: everywhere</option>
            </select>
        </div>
    </form>

    <div class="grid gap-3">
        @forelse($listings as $l)
            <div class="group uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-2.5 pr-4 flex gap-3 min-h-[170px] items-stretch ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:shadow-[0_16px_34px_rgba(0,43,37,0.5)] hover:-translate-y-1 transition-all duration-300" style="--i:{{ $loop->index % 8 }}">
                <a href="{{ route('listings.show', $l) }}" class="relative w-[38%] min-w-[140px] rounded-xl bg-gradient-to-br from-uni-teal to-uni-tealdeep shrink-0 overflow-hidden flex items-center justify-center text-uni-gold/50">
                    @if($l->firstImage() || $l->cover_video)@include('partials.card-media-slideshow', ['images' => $l->imageUrls(), 'video' => $l->coverVideoUrl()])@else
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Z"/></svg>
                    @endif
                    <span class="absolute left-2 top-2 bg-uni-ink/60 backdrop-blur text-white text-[10px] font-bold px-2 py-0.5 rounded-full">{{ $l->category }}</span>
                    <span class="absolute left-2 bottom-2 bg-uni-gold text-uni-tealdeep font-black text-xs px-3 py-1 rounded-full shadow-md">KSh {{ number_format($l->price) }}{{ $l->priceSuffix() }}</span>
                    <form method="POST" action="{{ route('listings.save', $l) }}" class="absolute right-1.5 top-1.5">
                        @csrf
                        <button class="w-8 h-8 rounded-full bg-uni-tealdeep/85 backdrop-blur shadow flex items-center justify-center text-white hover:text-uni-gold transition" data-tooltip="{{ $savedIds->has($l->id) ? 'Remove from saved' : 'Save for later' }}" aria-label="Save listing"><svg class="w-5 h-5" fill="{{ $savedIds->has($l->id) ? '#F5B800' : 'none' }}" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg></button>
                    </form>
                </a>
                <div class="flex-1 min-w-0 flex flex-col py-1">
                    <a href="{{ route('listings.show', $l) }}" class="font-extrabold text-[16px] leading-snug line-clamp-2 hover:text-uni-teal">{{ $l->title }}</a>
                    <div class="text-xs text-uni-ink/70 mt-0.5">{{ $type === 'product' ? ucfirst($l->condition).' · ' : '' }}{{ $l->seller?->name ?? 'Student' }} · {{ $l->university?->displayName() }}</div>
                    @if($l->reviews_count)
                        <div class="mt-1.5 flex items-center gap-1.5">
                            <x-rating-stars :rating="$l->reviews_avg_rating" class="[&_svg]:w-3 [&_svg]:h-3" />
                            <span class="text-[11px] font-bold text-uni-ink/70">{{ number_format($l->reviews_avg_rating, 1) }}</span>
                            <span class="text-[10px] text-uni-ink/40">({{ $l->reviews_count }})</span>
                        </div>
                    @endif
                    <div class="mt-auto pt-2 flex items-center justify-between gap-2">
                        @if($l->negotiable)<span class="text-[11px] text-uni-ink/50 font-semibold">Negotiable</span>@else<span></span>@endif
                        <a href="{{ route('listings.show', $l) }}" class="w-9 h-9 rounded-full bg-[#ffe18a] text-[#8a6d00] grid place-items-center text-lg font-extrabold hover:scale-105 transition shrink-0">›</a>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-16 text-white/60">
                <svg class="uni-bob w-20 h-20 mx-auto mb-4 text-uni-gold/40" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/>
                </svg>
                @if($filters['search'] || $filters['category'] || $filters['universityId'] || $filters['maxPrice'])
                    <p class="text-lg font-semibold">No results{{ $filters['search'] ? ' for “'.$filters['search'].'”' : '' }}</p>
                    <p class="text-sm mt-1">Try a different search or clear the filters.</p>
                    <a href="{{ route('listings.index', ['type' => $type]) }}" class="inline-block mt-4 bg-uni-gold text-uni-tealdeep font-bold px-5 py-2 rounded-full text-sm hover:bg-uni-golddark transition">Clear search & filters</a>
                @else
                    <p class="text-lg font-semibold">Nothing here yet</p><p class="text-sm mt-1">Be the first to {{ $type === 'housing' ? 'post a place' : ($type === 'service' ? 'offer a service' : 'list something') }}.</p>
                @endif
            </div>
        @endforelse
    </div>
    <div class="mt-6">{{ $listings->links() }}</div>

    {{-- FAB --}}
    <button type="button" class="uni-fab" data-menu="uni-fab-menu" aria-label="Quick actions">＋</button>
    <div class="uni-fab-menu" id="uni-fab-menu">
        <a href="{{ route('listings.create', ['type' => 'product']) }}">🛍️ List an item</a>
        <a href="{{ route('listings.create', ['type' => 'service']) }}">🛠️ Offer a service</a>
        <a href="{{ route('listings.create', ['type' => 'housing']) }}">🏠 Post housing</a>
    </div>
</x-app-layout>
