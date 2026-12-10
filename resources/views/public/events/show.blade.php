@extends('layouts.public')

@section('content')
<section class="pub-section" style="padding-top:2rem">
    <div class="lp-container pub-split">
        <article class="pub-detail">
            @if($event->coverUrl())
                <div class="pub-detail-hero"><img src="{{ $event->coverUrl() }}" alt="{{ $event->title }} event cover" fetchpriority="high"></div>
            @endif
            <div class="pub-detail-body">
                <div class="pub-card-meta">
                    <span class="pub-pill gold">{{ $event->category }}</span>
                    @if($expired)<span class="pub-pill">{{ $event->status === 'cancelled' ? 'Cancelled' : 'Past event' }}</span>@endif
                    @if($event->is_paid)<span class="pub-pill">KSh {{ number_format((float) $event->price) }}</span>@else<span class="pub-pill">Free</span>@endif
                </div>
                <h1>{{ $event->title }}</h1>
                <div class="pub-card-meta" style="margin-top:1rem">
                    <span class="pub-pill">{{ $event->starts_at->format('l, j F Y') }}</span>
                    <span class="pub-pill">{{ $event->starts_at->format('g:i A') }}@if($event->ends_at)–{{ $event->ends_at->format('g:i A') }}@endif</span>
                    <span class="pub-pill">{{ $event->venue }}</span>
                    @if($event->university)<span class="pub-pill">{{ $event->university->displayName() }}</span>@endif
                    <span class="pub-pill">{{ $event->attendees_count }} going</span>
                </div>
                <div class="description">{{ $event->description ?: 'Event details are limited. Contact the organiser through UniLife for clarification before paying or travelling.' }}</div>
                <div class="pub-actions">
                    @auth
                        <a class="lp-btn lp-btn-primary" href="{{ route('events.show', $event) }}">Open in UniLife</a>
                    @else
                        <a class="lp-btn lp-btn-primary" href="{{ route('register') }}">Join UniLife to RSVP</a>
                        <a class="lp-btn lp-btn-outline" style="color:#0B3D3A;border-color:rgba(11,61,58,.25)" href="{{ route('login') }}">Log in</a>
                    @endauth
                    <a class="lp-btn lp-btn-outline" style="color:#0B3D3A;border-color:rgba(11,61,58,.25)" href="{{ $event->calendarUrl() }}" rel="noopener noreferrer">Add to Google Calendar</a>
                </div>
                @if($expired)
                    <p class="pub-note">This event is no longer upcoming. The page remains available for context but is marked noindex so expired events do not clutter search results.</p>
                @endif
            </div>
        </article>
        <aside class="pub-side-box pub-grid">
            @if($event->university)
                <div class="pub-card">
                    <h2>More at {{ $event->university->displayName() }}</h2>
                    <p>Explore student life, housing guidance, study communities and other genuine events connected to {{ $event->university->name }}.</p>
                    <a href="{{ route('public.universities.show', $event->university) }}" style="font-weight:800;color:#0B3D3A">Visit university page →</a>
                </div>
            @endif
            <div class="pub-card">
                <h2>Before you attend</h2>
                <p>Confirm the venue, ending time, ticket instructions and return transport. Avoid paying unclear numbers or travelling late without a plan.</p>
                <a href="{{ route('public.guides.show', 'campus-activities-and-events') }}" style="font-weight:800;color:#0B3D3A">Read the event safety guide →</a>
            </div>
        </aside>
    </div>
</section>
@endsection
