@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">Student guides</span>
        <h1>Practical guides for Kenyan university life.</h1>
        <p class="pub-lede">Original, Kenya-specific guidance on the decisions students actually face: friendships, study partners, accommodation, budgets, events, study methods and small businesses.</p>
    </div>
</section>
<section class="pub-section">
    <div class="lp-container pub-grid pub-grid-2">
        @foreach($guides as $guide)
            <a class="pub-card" href="{{ route('public.guides.show', $guide['slug']) }}">
                <div class="pub-card-meta"><span class="pub-pill gold">{{ $guide['read_time'] }} min read</span>@foreach(array_slice($guide['keywords'], 0, 1) as $keyword)<span class="pub-pill">{{ $keyword }}</span>@endforeach</div>
                <h2>{{ $guide['title'] }}</h2>
                <p>{{ $guide['excerpt'] }}</p>
                <p style="font-weight:800;color:#0B3D3A;margin-bottom:0">Read guide →</p>
            </a>
        @endforeach
    </div>
</section>
@endsection
