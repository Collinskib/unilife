@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">410</span>
        <h1>This content has been removed.</h1>
        <p class="pub-lede">The page is permanently unavailable. You can still browse current university pages, events, guides, marketplace listings and student tools.</p>
        <div class="pub-actions">
            <a class="lp-btn lp-btn-primary" href="{{ route('public.events.index') }}">Browse current events</a>
            <a class="lp-btn lp-btn-outline" href="{{ route('public.marketplace.index') }}">Browse marketplace</a>
        </div>
    </div>
</section>
@endsection
