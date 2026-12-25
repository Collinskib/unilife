@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">Campus events</span>
        <h1>Find genuine university events in Kenya.</h1>
        <p class="pub-lede">Browse active upcoming events posted for Kenyan university communities: academic sessions, club meetups, sports, culture, volunteering, business and entertainment.</p>
        <div class="pub-card-meta" style="margin-top:1.4rem">
            <a class="pub-pill {{ ! $activeCategory ? 'gold' : '' }}" style="text-decoration:none" href="{{ route('public.events.index') }}">All events</a>
            @foreach($categories as $category)
                <a class="pub-pill {{ $activeCategory === $category ? 'gold' : '' }}" style="text-decoration:none" href="{{ route('public.events.index', ['category' => $category]) }}">{{ $category }}</a>
            @endforeach
        </div>
    </div>
</section>
<section class="pub-section">
    <div class="lp-container pub-list">
        @forelse($events as $event)
            <a class="pub-list-item" href="{{ route('public.events.show', $event) }}">
                <div class="pub-card-meta">
                    <span class="pub-pill gold">{{ $event->category }}</span>
                    <span class="pub-pill">{{ $event->starts_at->format('D j M Y, g:i A') }}</span>
                    @if($event->university)<span class="pub-pill">{{ $event->university->displayName() }}</span>@endif
                    <span class="pub-pill">{{ $event->attendees_count }} going</span>
                </div>
                <h2>{{ $event->title }}</h2>
                <p>{{ $event->venue }}@if($event->location), {{ $event->location }}@endif · {{ \Illuminate\Support\Str::limit($event->description, 170) }}</p>
            </a>
        @empty
            <div class="pub-empty">
                @if($activeCategory)
                <p style="margin:0 0 .8rem">No events in this category yet. Check back soon, or browse everything that's happening.</p>
                @else
                <p style="margin:0 0 .8rem">No upcoming events yet. Check back soon, or be the first to post one.</p>
                @endif
                <div class="pub-actions" style="margin-top:0">
                    <a class="pub-pill gold" style="text-decoration:none" href="{{ route('public.events.index') }}">Browse all events</a>
                    <a class="pub-pill gold" style="text-decoration:none" href="{{ route('register') }}">Join UniLife to post one</a>
                </div>
            </div>
        @endforelse
        {{ $events->links() }}
    </div>
</section>
@endsection
