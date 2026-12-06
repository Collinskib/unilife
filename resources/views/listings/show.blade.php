<x-app-layout>
    <x-slot:title>{{ $listing->title }}</x-slot:title>
    <div class="max-w-3xl">
        <div class="bg-uni-cream text-uni-ink rounded-[20px] overflow-hidden ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
            <div class="h-56 md:h-72 bg-uni-teallight relative">
                @if($listing->firstImage())<img id="listing-main-img" src="{{ $listing->imageUrl($listing->firstImage()) }}" class="w-full h-full object-cover cursor-zoom-in transition-opacity duration-300" onclick="document.getElementById('listing-lightbox-img').src=this.src;document.getElementById('listing-lightbox').classList.remove('hidden')">@else
                    <div class="w-full h-full flex items-center justify-center text-uni-gold/60"><svg class="w-20 h-20" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Z"/></svg></div>
                @endif
                @if($listing->status === 'sold')<span class="absolute inset-0 bg-black/60 flex items-center justify-center text-uni-gold font-extrabold text-3xl">SOLD</span>@endif
            </div>
            @if($listing->images && count($listing->images) > 1)
                <div class="flex gap-2 px-5 pt-3 overflow-x-auto">
                    @foreach($listing->images as $img)<button type="button" onclick="var m=document.getElementById('listing-main-img');m.style.opacity=0;setTimeout(function(){m.src='{{ $listing->imageUrl($img) }}';m.style.opacity=1},150)" class="h-16 w-16 rounded-lg overflow-hidden shrink-0 ring-2 ring-transparent hover:ring-uni-gold transition-all"><img src="{{ $listing->imageUrl($img) }}" class="w-full h-full object-cover"></button>@endforeach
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
                @if($reviews->isNotEmpty())
                    <div class="mt-2 flex items-center gap-2">
                        <x-rating-stars :rating="$averageRating" class="text-base" />
                        <span class="text-sm font-bold">{{ number_format($averageRating, 1) }}</span>
                        <span class="text-xs text-uni-ink/50">· {{ $reviews->count() }} review{{ $reviews->count() === 1 ? '' : 's' }}</span>
                    </div>
                @endif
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

        {{-- Reviews --}}
        <div class="mt-6 uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-5 md:p-6 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
            <h2 class="font-extrabold mb-4">Reviews <span class="text-xs font-normal text-uni-ink/50">({{ $reviews->count() }})</span></h2>

            @forelse($reviews as $r)
                <div class="py-3 border-b border-uni-ink/10 last:border-0">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('people.show', $r->reviewer->username ?: $r->reviewer->id) }}" class="w-9 h-9 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center text-xs font-bold overflow-hidden shrink-0">@if($r->reviewer->avatar)<img src="{{ Storage::url($r->reviewer->avatar) }}" class="w-full h-full object-cover">@else{{ $r->reviewer->initials() }}@endif</a>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-bold truncate">{{ $r->reviewer->name }}</div>
                            <div class="text-[11px] text-uni-ink/50">{{ $r->created_at->diffForHumans() }}</div>
                        </div>
                        <x-rating-stars :rating="$r->rating" />
                        @if($r->user_id === auth()->id() || auth()->user()->role === 'admin')
                            <form method="POST" action="{{ route('listings.reviews.destroy', [$listing, $r]) }}" onsubmit="return confirm('Delete this review?')">@csrf @method('DELETE')
                                <button class="text-xs text-uni-ink/40 hover:text-red-600">Delete</button>
                            </form>
                        @endif
                    </div>
                    @if($r->body)<p class="mt-2 text-sm text-uni-ink/80 whitespace-pre-line">{{ $r->body }}</p>@endif
                    @if($r->seller_reply)
                        <div class="mt-3 ml-4 pl-3 border-l-4 border-uni-gold bg-uni-gold/10 rounded-r-xl px-3 py-2">
                            <div class="text-[11px] font-bold text-uni-tealdeep">Seller response · {{ $r->seller_reply_at?->diffForHumans() }}</div>
                            <p class="text-sm text-uni-ink/80 mt-0.5 whitespace-pre-line">{{ $r->seller_reply }}</p>
                        </div>
                    @endif
                    @if($isOwner)
                        <form method="POST" action="{{ route('listings.reviews.reply', [$listing, $r]) }}" class="mt-3 flex gap-2">
                            @csrf
                            <input name="reply" value="{{ $r->seller_reply }}" placeholder="{{ $r->seller_reply ? 'Update your reply…' : 'Reply to this review…' }}" class="flex-1 rounded-full border-uni-ink/15 text-xs px-3 py-1.5" maxlength="1000">
                            <button class="text-xs font-bold text-uni-teal border border-uni-teal/40 rounded-full px-3 py-1 hover:bg-uni-teal hover:text-white transition">{{ $r->seller_reply ? 'Update' : 'Reply' }}</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-uni-ink/50">No reviews yet{{ $isOwner ? ' — share this listing with buyers to get some!' : ' — be the first to review!' }}.</p>
            @endforelse

            @if(! $isOwner)
                <form method="POST" action="{{ route('listings.reviews.store', $listing) }}" class="mt-4 pt-4 border-t border-uni-ink/10">
                    @csrf
                    <div class="text-sm font-bold mb-2">{{ $myReview ? 'Update your review' : 'Write a review' }}</div>
                    <div x-data="{ r: {{ $myReview?->rating ?? 0 }} }" class="flex items-center gap-1 mb-2">
                        <template x-for="i in 5" :key="i">
                            <button type="button" @click="r = i; $el.classList.remove('uni-btn-pop'); void $el.offsetWidth; $el.classList.add('uni-btn-pop')" class="text-2xl leading-none transition" :class="i <= r ? 'text-uni-golddark' : 'text-uni-ink/20 hover:text-uni-ink/40'">★</button>
                        </template>
                        <span class="text-xs text-uni-ink/50 ml-2" x-text="r ? r + ' / 5' : 'Tap to rate'"></span>
                        <input type="hidden" name="rating" :value="r">
                    </div>
                    <textarea name="body" rows="2" maxlength="1000" placeholder="How was the item, service or place?" class="w-full rounded-xl border-uni-ink/15 text-sm">{{ $myReview?->body }}</textarea>
                    <button :disabled="! r" class="mt-2 bg-uni-gold text-uni-tealdeep font-bold px-5 py-2 rounded-full text-sm disabled:opacity-40 disabled:cursor-not-allowed">{{ $myReview ? 'Update review' : 'Post review' }}</button>
                </form>
            @endif
        </div>

        @if($sellerListings->count())
            <h2 class="font-extrabold mt-6 mb-3 text-white tracking-tight">More from {{ $listing->seller->name }} <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h2>
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach($sellerListings as $sl)
                    <a href="{{ route('listings.show', $sl) }}" class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-4 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:-translate-y-1 hover:shadow-[0_14px_30px_rgba(0,43,37,0.45)] transition-all duration-300" style="--i:{{ $loop->index }}"><div class="font-bold">{{ $sl->title }}</div><div class="text-sm text-uni-golddark font-bold mt-1">KSh {{ number_format($sl->price) }}{{ $sl->priceSuffix() }}</div></a>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Lightbox --}}
    <div id="listing-lightbox" class="hidden fixed inset-0 z-50 bg-black/85 backdrop-blur-sm flex items-center justify-center p-6 cursor-zoom-out" onclick="this.classList.add('hidden')">
        <img id="listing-lightbox-img" src="" class="max-w-full max-h-full rounded-xl shadow-2xl object-contain" alt="{{ $listing->title }}">
    </div>
</x-app-layout>
