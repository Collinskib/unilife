@extends('layouts.public')

@section('content')
<section class="pub-section" style="padding-top:2rem">
    <div class="lp-container pub-split">
        <article class="pub-detail">
            @if($listing->imageUrl($listing->firstImage()))
                <div class="pub-detail-hero"><img src="{{ $listing->imageUrl($listing->firstImage()) }}" alt="{{ $listing->title }} listing photo" fetchpriority="high"></div>
            @endif
            <div class="pub-detail-body">
                <div class="pub-card-meta">
                    <span class="pub-pill gold">{{ $listing->category }}</span>
                    <span class="pub-pill">{{ ucfirst($listing->type) }}</span>
                    @if($listing->condition)<span class="pub-pill">{{ ucfirst($listing->condition) }}</span>@endif
                    @if($listing->status !== 'active')<span class="pub-pill">{{ ucfirst($listing->status) }}</span>@endif
                </div>
                <h1>{{ $listing->title }}</h1>
                <div class="pub-price">KSh {{ number_format((float) $listing->price) }}<span style="font-size:1rem;color:#66746f">{{ $listing->priceSuffix() }}</span></div>
                <div class="pub-card-meta">
                    @if($listing->university)<span class="pub-pill">{{ $listing->university->displayName() }}</span>@endif
                    @if($listing->pickup_location)<span class="pub-pill">{{ $listing->pickup_location }}</span>@endif
                    @if($listing->negotiable)<span class="pub-pill">Negotiable</span>@endif
                </div>
                <div class="description">{{ $listing->description }}</div>
                <div class="pub-actions">
                    @auth
                        <a class="lp-btn lp-btn-primary" href="{{ route('listings.show', $listing) }}">Open in UniLife</a>
                    @else
                        <a class="lp-btn lp-btn-primary" href="{{ route('register') }}">Join UniLife to contact seller</a>
                        <a class="lp-btn lp-btn-outline" style="color:#0B3D3A;border-color:rgba(11,61,58,.25)" href="{{ route('login') }}">Log in</a>
                    @endauth
                </div>
                @unless($indexable)
                    <p class="pub-note">This listing is not indexable because it is expired/inactive or does not yet contain enough original detail to be useful in search.</p>
                @endunless
            </div>
        </article>
        <aside class="pub-side-box pub-grid">
            <div class="pub-card">
                <h2>Buying safely</h2>
                <p>Inspect the item before paying where possible. For housing, verify the room, contract, included costs and exact location before sending a deposit.</p>
                <a href="{{ route('public.guides.show', 'student-accommodation-kenya') }}" style="font-weight:800;color:#0B3D3A">Read the housing checklist →</a>
            </div>
            @if($listing->university)
                <div class="pub-card">
                    <h2>{{ $listing->university->displayName() }} community</h2>
                    <p>See events, student-life guidance and more marketplace activity connected to {{ $listing->university->name }}.</p>
                    <a href="{{ route('public.universities.show', $listing->university) }}" style="font-weight:800;color:#0B3D3A">Visit university page →</a>
                </div>
            @endif
        </aside>
    </div>
</section>
@endsection
