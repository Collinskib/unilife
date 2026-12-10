@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">{{ $university->displayName() }} events</span>
        <h1>Upcoming {{ $university->name }} events.</h1>
        <p class="pub-lede">Genuine active student events connected to {{ $university->name }}. Expired and cancelled events are not promoted as upcoming opportunities.</p>
    </div>
</section>
<section class="pub-section">
    <div class="lp-container pub-list">
        @forelse($events as $event)
            <a class="pub-list-item" href="{{ route('public.events.show', $event) }}">
                <div class="pub-card-meta"><span class="pub-pill gold">{{ $event->category }}</span><span class="pub-pill">{{ $event->starts_at->format('D j M Y, g:i A') }}</span><span class="pub-pill">{{ $event->attendees_count }} going</span></div>
                <h2>{{ $event->title }}</h2>
                <p>{{ $event->venue }}@if($event->location), {{ $event->location }}@endif · {{ \Illuminate\Support\Str::limit($event->description, 150) }}</p>
            </a>
        @empty
            <div class="pub-empty">No upcoming active events are currently listed for {{ $university->displayName() }}. This page is marked noindex while thin rather than pretending there is activity.</div>
        @endforelse
        {{ $events->links() }}
    </div>
</section>
@endsection
