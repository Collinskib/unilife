@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">Student marketplace</span>
        <h1>{{ $category ? 'Student '.$category.' listings in Kenya.' : 'Buy and sell within Kenyan university communities.' }}</h1>
        <p class="pub-lede">Browse active listings from student communities. Compare details, verify what you are buying, and use clear payment and meeting precautions.</p>
        <div class="pub-card-meta" style="margin-top:1.4rem">
            @foreach($types as $key => $label)
                <a class="pub-pill {{ $type === $key ? 'gold' : '' }}" style="text-decoration:none" href="{{ route('public.marketplace.index', ['type' => $key]) }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
</section>
<section class="pub-section">
    <div class="lp-container pub-grid pub-grid-3">
        @forelse($listings as $listing)
            <a class="pub-card" href="{{ route('public.marketplace.show', $listing) }}">
                @if($listing->imageUrl($listing->firstImage()))<div class="pub-media"><img src="{{ $listing->imageUrl($listing->firstImage()) }}" alt="{{ $listing->title }} listing photo" loading="lazy"></div>@endif
                <div class="pub-card-meta">
                    <span class="pub-pill gold">{{ $listing->category }}</span>
                    <span class="pub-pill">KSh {{ number_format((float) $listing->price) }}{{ $listing->priceSuffix() }}</span>
                    @if($listing->university)<span class="pub-pill">{{ $listing->university->displayName() }}</span>@endif
                </div>
                <h2>{{ $listing->title }}</h2>
                <p>{{ \Illuminate\Support\Str::limit($listing->description, 135) }}</p>
            </a>
        @empty
            <div class="pub-empty" style="grid-column:1/-1">No active listings are currently available in this view. Thin empty marketplace pages are marked noindex rather than indexed as if they are useful inventory.</div>
        @endforelse
    </div>
    <div class="lp-container" style="margin-top:1rem">{{ $listings->links() }}</div>
</section>
@endsection
