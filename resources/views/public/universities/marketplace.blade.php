@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">{{ $university->displayName() }} marketplace</span>
        <h1>Student marketplace near {{ $university->name }}.</h1>
        <p class="pub-lede">Browse active listings posted for the {{ $university->displayName() }} student community. Verify items, housing and payment details before committing.</p>
    </div>
</section>
<section class="pub-section">
    <div class="lp-container pub-grid pub-grid-3">
        @forelse($listings as $listing)
            <a class="pub-card" href="{{ route('public.marketplace.show', $listing) }}">
                @if($listing->imageUrl($listing->firstImage()))<div class="pub-media"><img src="{{ $listing->imageUrl($listing->firstImage()) }}" alt="{{ $listing->title }} listing photo" loading="lazy"></div>@endif
                <div class="pub-card-meta"><span class="pub-pill gold">{{ $listing->category }}</span><span class="pub-pill">KSh {{ number_format((float) $listing->price) }}{{ $listing->priceSuffix() }}</span></div>
                <h2>{{ $listing->title }}</h2>
                <p>{{ \Illuminate\Support\Str::limit($listing->description, 130) }}</p>
            </a>
        @empty
            <div class="pub-empty" style="grid-column:1/-1">No active listings are currently available for {{ $university->displayName() }}. This page is marked noindex while thin.</div>
        @endforelse
    </div>
    <div class="lp-container" style="margin-top:1rem">{{ $listings->links() }}</div>
</section>
@endsection
