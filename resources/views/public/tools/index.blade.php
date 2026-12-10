@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">Student tools</span>
        <h1>Free tools for decisions students actually make.</h1>
        <p class="pub-lede">These are functional worksheets and generators, not thin keyword pages. Use them in the browser; no account is required.</p>
    </div>
</section>
<section class="pub-section">
    <div class="lp-container pub-grid pub-grid-2">
        <a class="pub-card" href="{{ route('public.tools.show', 'student-budget-calculator') }}">
            <span class="pub-pill gold">Money</span>
            <h2>Student budget calculator</h2>
            <p>Allocate monthly income across rent, food, transport, data, personal care, academic costs, savings and emergencies.</p>
        </a>
        <a class="pub-card" href="{{ route('public.tools.show', 'study-timetable-generator') }}">
            <span class="pub-pill gold">Study</span>
            <h2>Study timetable generator</h2>
            <p>Create a realistic weekly revision plan around lectures, work, commuting, assignments and rest.</p>
        </a>
        <a class="pub-card" href="{{ route('public.tools.show', 'campus-event-planner') }}">
            <span class="pub-pill gold">Events</span>
            <h2>Campus event planner</h2>
            <p>Plan the practical pieces of a student event: venue, budget, promotion, tickets, safety and day-of roles.</p>
        </a>
        <a class="pub-card" href="{{ route('public.tools.show', 'student-accommodation-comparison') }}">
            <span class="pub-pill gold">Housing</span>
            <h2>Accommodation comparison tool</h2>
            <p>Compare hostels and rentals using total cost, distance, water, power, safety, internet and contract terms.</p>
        </a>
    </div>
</section>
@endsection
