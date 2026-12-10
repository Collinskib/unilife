@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">404</span>
        <h1>This campus page does not exist.</h1>
        <p class="pub-lede">The link may be old, mistyped or pointing at content that is no longer public. Try a useful public section instead.</p>
        <div class="pub-actions">
            <a class="lp-btn lp-btn-primary" href="{{ url('/') }}">Go home</a>
            <a class="lp-btn lp-btn-outline" href="{{ route('public.universities.index') }}">Explore universities</a>
            <a class="lp-btn lp-btn-outline" href="{{ route('public.guides.index') }}">Read student guides</a>
        </div>
    </div>
</section>
@endsection
