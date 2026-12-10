@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">Student guide · {{ $guide['read_time'] }} min read</span>
        <h1>{{ $guide['title'] }}</h1>
        <p class="pub-lede">{{ $guide['excerpt'] }}</p>
    </div>
</section>
<section class="pub-section">
    <div class="lp-container pub-split">
        <article class="pub-prose">
            @foreach($guide['sections'] as $section)
                <h2>{{ $section['heading'] }}</h2>
                @foreach(explode("\n\n", trim($section['body'])) as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
                @if(! empty($section['points']))
                    <ul>
                        @foreach($section['points'] as $point)
                            <li>{{ $point }}</li>
                        @endforeach
                    </ul>
                @endif
            @endforeach

            @if(! empty($guide['faqs']))
                <div class="pub-faq">
                    <h2>Common questions</h2>
                    @foreach($guide['faqs'] as $faq)
                        <details>
                            <summary>{{ $faq['question'] }}</summary>
                            <p>{{ $faq['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            @endif
        </article>
        <aside class="pub-side-box pub-grid">
            <div class="pub-card">
                <h2>Use a student tool</h2>
                <p>Turn the guide into a decision with a practical UniLife tool.</p>
                <div class="pub-grid">
                    <a href="{{ route('public.tools.show', 'student-budget-calculator') }}" style="font-weight:800;color:#0B3D3A">Budget calculator →</a>
                    <a href="{{ route('public.tools.show', 'study-timetable-generator') }}" style="font-weight:800;color:#0B3D3A">Study timetable generator →</a>
                    <a href="{{ route('public.tools.show', 'student-accommodation-comparison') }}" style="font-weight:800;color:#0B3D3A">Accommodation comparison →</a>
                </div>
            </div>
            <div class="pub-card">
                <h2>Find your campus</h2>
                <p>University pages connect the guides to real campus context, events, public study groups and active listings.</p>
                <a href="{{ route('public.universities.index') }}" style="font-weight:800;color:#0B3D3A">Explore universities →</a>
            </div>
            <div class="pub-card">
                <h2>More guides</h2>
                @foreach(config('student_guides') as $otherSlug => $other)
                    @if($otherSlug !== $slug)
                        <a href="{{ route('public.guides.show', $otherSlug) }}" style="display:block;font-weight:750;color:#0B3D3A;margin:.5rem 0">{{ $other['title'] }}</a>
                    @endif
                @endforeach
            </div>
        </aside>
    </div>
</section>
@endsection
