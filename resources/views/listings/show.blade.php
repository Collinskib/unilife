<x-app-layout>
    <x-slot:title>{{ $listing->title }}</x-slot:title>
    <div class="max-w-3xl">
        <div class="bg-uni-cream text-uni-ink rounded-2xl overflow-hidden shadow-lg">
            <div class="h-56 md:h-72 bg-uni-teallight relative">
                @if($listing->firstImage())<img src="{{ $listing->imageUrl($listing->firstImage()) }}" class="w-full h-full object-cover">@else
                    <div class="w-full h-full flex items-center justify-center text-uni-gold/60"><svg class="w-20 h-20" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Z"/></svg></div>
                @endif
                @if($listing->status === 'sold')<span class="absolute inset-0 bg-black/60 flex items-center justify-center text-uni-gold font-extrabold text-3xl">SOLD</span>@endif
            </div>
            @if($listing->images && count($listing->images) > 1)
                <div class="flex gap-2 px-5 pt-3 overflow-x-auto">
                    @foreach($listing->images as $img)<img src="{{ $listing->imageUrl($img) }}" class="h-16 w-16 rounded-lg object-cover shrink-0">@endforeach
                </div>
            @endif
            <div class="p-5 md:p-7">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="bg-uni-teal text-uni-gold text-xs font-bold px-3 py-1 rounded-full">{{ $listing->category }}</span>
                    @if(($listing->type ?? 'product') === 'product')<span class="text-xs text-uni-ink/60 font-semibold capitalize">{{ $listing->condition }}</span>@endif
                    <span class="text-xs text-uni-ink/50 font-semibold">{{ \App\Models\Listing::TYPES[$listing->type ?? 'product'] ?? '' }}</span>
                    @if($listing->negotiable)<span class="text-xs text-uni-golddark font-bold">Negotiable</span>@endif
                </div>
                <h1 class="text-2xl md:text-3xl font-extrabold">{{ $listing->title }}</h1>
                <div class="mt-2 text-3xl font-extrabold text-uni-golddark">KSh {{ number_format($listing->price) }}<span class="text-base font-bold text-uni-ink/60">{{ $listing->priceSuffix() }}</span></div>
                <div class="mt-3 text-sm text-uni-ink/70 space-y-1">
                    <div>🏛️ {{ $listing->university?->name }}</div>
                    @if($listing->pickup_location)<div>📍 Pickup: {{ $listing->pickup_location }}</div>@endif
                </div>
                @if($listing->description)<p class="mt-4 text-uni-ink/80 whitespace-pre-line leading-relaxed">{{ $listing->description }}</p>@endif
                <div class="mt-5 flex flex-wrap items-center gap-2">
                    @if(! $isOwner)
                        <a href="{{ route('messages.to', $listing->seller->username ?: $listing->seller->id) }}" class="px-6 py-2.5 rounded-full font-bold text-sm bg-uni-gold text-uni-tealdeep">Message seller</a>
                        <form method="POST" action="{{ route('listings.save', $listing) }}">@csrf
                            <button class="px-5 py-2.5 rounded-full font-semibold text-sm border border-uni-ink/20">{{ $saved ? '★ Saved' : '☆ Save' }}</button>
                        </form>
                    @else
                        <a href="{{ route('listings.edit', $listing) }}" class="px-5 py-2 rounded-full text-sm font-semibold bg-uni-teal text-white">Edit listing</a>
                        <form method="POST" action="{{ route('listings.sold', $listing) }}">@csrf
                            <button class="px-5 py-2 rounded-full text-sm font-semibold border border-uni-ink/20">{{ $listing->status==='sold' ? 'Relist item' : 'Mark as sold' }}</button>
                        </form>
                        <form method="POST" action="{{ route('listings.destroy', $listing) }}" onsubmit="return confirm('Delete this listing?')">@csrf @method('DELETE')
                            <button class="px-5 py-2 rounded-full text-sm font-semibold text-red-600 border border-red-200">Delete</button>
                        </form>
                    @endif
                </div>
                <div class="mt-5 pt-4 border-t border-uni-ink/10 flex items-center gap-3">
                    <a href="{{ route('people.show', $listing->seller->username ?: $listing->seller->id) }}" class="w-11 h-11 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center font-bold overflow-hidden">@if($listing->seller->avatar)<img src="{{ Storage::url($listing->seller->avatar) }}" class="w-full h-full object-cover">@else{{ $listing->seller->initials() }}@endif</a>
                    <div>
                        <a href="{{ route('people.show', $listing->seller->username ?: $listing->seller->id) }}" class="font-bold hover:underline">{{ $listing->seller->name }}</a>
                        <div class="text-xs text-uni-ink/60">{{ $listing->seller->university?->displayName() }} · {{ $listing->seller->course }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('reports.store') }}" class="mt-4">@csrf
                    <input type="hidden" name="reportable_type" value="listing"><input type="hidden" name="reportable_id" value="{{ $listing->id }}"><input type="hidden" name="reason" value="Fraudulent listing">
                    <button class="text-xs text-uni-ink/40 hover:text-red-500 underline">Report this listing</button>
                </form>
            </div>
        </div>
        @if($sellerListings->count())
            <h2 class="font-extrabold mt-6 mb-3">More from {{ $listing->seller->name }}</h2>
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach($sellerListings as $sl)
                    <a href="{{ route('listings.show', $sl) }}" class="bg-uni-cream text-uni-ink rounded-2xl p-4 hover:shadow-lg transition"><div class="font-bold">{{ $sl->title }}</div><div class="text-sm text-uni-golddark font-bold mt-1">KSh {{ number_format($sl->price) }}{{ $sl->priceSuffix() }}</div></a>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>
