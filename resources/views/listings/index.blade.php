<x-app-layout>
    <x-slot:title>{{ $types[$type] }}</x-slot:title>
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-extrabold">{{ $types[$type] }} <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>
        <a href="{{ route('listings.create', ['type' => $type]) }}" class="bg-uni-gold text-uni-tealdeep font-bold text-sm px-4 py-2 rounded-full hover:bg-uni-golddark transition shrink-0">{{ $type === 'product' ? '+ List an Item' : ($type === 'service' ? '+ Offer a Service' : '+ Post Housing') }}</a>
    </div>

    <div class="flex gap-2 mb-5">
        @foreach($types as $t => $label)
            <a href="{{ route('listings.index', ['type' => $t]) }}" class="px-4 py-1.5 rounded-full text-sm font-bold transition {{ $type === $t ? 'bg-uni-gold text-uni-tealdeep' : 'bg-uni-cream/15 text-white/70 border border-white/10 hover:text-uni-gold' }}">{{ $label }}</a>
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
                <option value="campus" @selected($filters['scope']==='campus')>My campus</option>
                <option value="all" @selected($filters['scope']==='all')>All universities</option>
            </select>
        </div>
    </form>

    <div class="grid gap-3 md:grid-cols-2">
        @forelse($listings as $l)
            <div class="bg-uni-cream text-uni-ink rounded-2xl p-3 flex gap-3 shadow-lg">
                <a href="{{ route('listings.show', $l) }}" class="w-28 h-28 md:w-32 md:h-32 rounded-xl bg-uni-teallight shrink-0 overflow-hidden flex items-center justify-center text-uni-gold/50">
                    @if($l->firstImage())<img src="{{ $l->imageUrl($l->firstImage()) }}" class="w-full h-full object-cover">@else
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Z"/></svg>
                    @endif
                </a>
                <div class="flex-1 min-w-0 flex flex-col">
                    <div class="flex items-start justify-between gap-2">
                        <a href="{{ route('listings.show', $l) }}" class="font-extrabold leading-tight hover:text-uni-teal">{{ $l->title }}</a>
                        <form method="POST" action="{{ route('listings.save', $l) }}">@csrf
                            <button class="text-uni-ink/40 hover:text-uni-golddark"><svg class="w-5 h-5" fill="{{ $savedIds->has($l->id) ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg></button>
                        </form>
                    </div>
                    <div class="text-[11px] text-uni-ink/50">{{ $l->category }}{{ $type === 'product' ? ' · '.ucfirst($l->condition) : '' }} · {{ $l->university?->displayName() }}</div>
                    @if($l->reviews_count)
                        <div class="mt-1 flex items-center gap-1.5">
                            <x-rating-stars :rating="$l->reviews_avg_rating" class="[&_svg]:w-3 [&_svg]:h-3" />
                            <span class="text-[11px] font-bold text-uni-ink/70">{{ number_format($l->reviews_avg_rating, 1) }}</span>
                            <span class="text-[10px] text-uni-ink/40">({{ $l->reviews_count }})</span>
                        </div>
                    @endif
                    <div class="mt-auto pt-2 flex items-center justify-between">
                        <span class="bg-uni-gold text-uni-tealdeep font-extrabold text-sm px-3 py-1 rounded-full">KSh {{ number_format($l->price) }}{{ $l->priceSuffix() }}</span>
                        @if($l->negotiable)<span class="text-[10px] text-uni-ink/50 font-semibold">Negotiable</span>@endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-2 text-center py-16 text-white/60"><p class="text-lg font-semibold">Nothing here yet</p><p class="text-sm mt-1">Be the first to {{ $type === 'housing' ? 'post a place' : ($type === 'service' ? 'offer a service' : 'list something') }}.</p></div>
        @endforelse
    </div>
    <div class="mt-6">{{ $listings->links() }}</div>
</x-app-layout>
