@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">Universities</span>
        <h1>University communities built around real Kenyan campuses.</h1>
        <p class="pub-lede">Explore practical university pages with local student-life guidance, campus context, genuine upcoming events, public study groups and active marketplace listings where they exist.</p>
    </div>
</section>

<section class="pub-section">
    <div class="lp-container pub-grid pub-grid-3">
        @forelse($universities as $university)
            <a class="pub-card" href="{{ route('public.universities.show', $university) }}">
                <div class="pub-card-meta">
                    <span class="pub-pill gold">{{ $university->type }}</span>
                    @if($university->county)<span class="pub-pill">{{ $university->county->name }}</span>@endif
                </div>
                <h2>{{ $university->name }}</h2>
                <p>{{ config('university_profiles.'.$university->slug.'.tagline') }}</p>
                <div class="pub-card-meta">
                    <span class="pub-pill">{{ $university->events_count }} upcoming events</span>
                    <span class="pub-pill">{{ $university->study_groups_count }} public study groups</span>
                    <span class="pub-pill">{{ $university->listings_count }} active listings</span>
                </div>
                <p style="font-weight:800;color:#0B3D3A;margin-bottom:0">Explore {{ $university->displayName() }} →</p>
            </a>
        @empty
            <div class="pub-empty" style="grid-column:1/-1">University pages are being prepared. Public pages are only published when they have university-specific substance.</div>
        @endforelse
    </div>
</section>
@endsection
