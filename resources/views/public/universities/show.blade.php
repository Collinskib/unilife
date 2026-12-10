@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">{{ $university->county?->name ? $university->county->name.' · ' : '' }}{{ $university->type }}</span>
        <h1>{{ $university->name }} student life, events and marketplace.</h1>
        <p class="pub-lede">{{ $profile['tagline'] ?? 'A practical university page for student life, events, study communities and local marketplace activity.' }}</p>
        <div class="pub-stat-row">
            <div class="pub-stat"><b>{{ $events->count() }}</b><span>upcoming events shown</span></div>
            <div class="pub-stat"><b>{{ $groups->count() }}</b><span>public study groups</span></div>
            <div class="pub-stat"><b>{{ $listings->count() }}</b><span>active listings shown</span></div>
        </div>
    </div>
</section>

<section class="pub-section">
    <div class="lp-container pub-split">
        <article class="pub-prose">
            <h2>Student life at {{ $university->displayName() }}</h2>
            <p>{{ $profile['intro'] ?? '' }}</p>
            <p>{{ $profile['student_life'] ?? '' }}</p>

            <h2>Accommodation decisions</h2>
            <p>{{ $profile['housing'] ?? '' }}</p>

            <h2>Transport and getting around</h2>
            <p>{{ $profile['transport'] ?? '' }}</p>

            @if($university->campuses->count())
                <h2>Campuses in UniLife’s directory</h2>
                <ul>
                    @foreach($university->campuses as $campus)
                        <li>{{ $campus->name }}@if($campus->town) — {{ $campus->town }}@endif</li>
                    @endforeach
                </ul>
            @endif

            <h2>Useful next steps</h2>
            <p>Use the university event page when you want something to do, the marketplace when you need to buy or sell within the student community, and the student guides when you are making decisions about friends, housing, money or study systems.</p>
            <ul>
                <li><a href="{{ route('public.universities.events', $university) }}" style="color:#0B3D3A;font-weight:800">Browse upcoming {{ $university->displayName() }} events</a></li>
                <li><a href="{{ route('public.universities.marketplace', $university) }}" style="color:#0B3D3A;font-weight:800">Browse the {{ $university->displayName() }} student marketplace</a></li>
                <li><a href="{{ route('public.guides.show', 'student-accommodation-kenya') }}" style="color:#0B3D3A;font-weight:800">Compare accommodation before paying a deposit</a></li>
                <li><a href="{{ route('public.tools.show', 'student-budget-calculator') }}" style="color:#0B3D3A;font-weight:800">Build a realistic student budget</a></li>
            </ul>
        </article>

        <aside class="pub-side-box pub-grid">
            <div class="pub-card">
                <h2>Official information</h2>
                <p>Academic requirements, fees, admissions and official announcements should always be confirmed through the university.</p>
                @if($profile['official_site'] ?? null)
                    <a class="lp-btn lp-btn-primary" style="display:inline-flex" href="{{ $profile['official_site'] }}" rel="noopener noreferrer">Visit official site</a>
                @endif
            </div>
            <div class="pub-card">
                <h2>Join the community</h2>
                <p>Create a free UniLife account to RSVP, join study groups, save listings and connect with students.</p>
                <a class="lp-btn lp-btn-primary" style="display:inline-flex" href="{{ route('register') }}">Join UniLife</a>
            </div>
        </aside>
    </div>
</section>

<section class="pub-section">
    <div class="lp-container">
        <div class="lp-section-head" style="margin-bottom:1.5rem">
            <div>
                <p class="lp-kicker">Live campus activity</p>
                <h2>Upcoming events at {{ $university->displayName() }}</h2>
            </div>
            <a href="{{ route('public.universities.events', $university) }}" class="lp-btn lp-btn-outline">View all events</a>
        </div>
        <div class="pub-grid pub-grid-3">
            @forelse($events as $event)
                <a class="pub-card" href="{{ route('public.events.show', $event) }}">
                    @if($event->coverUrl())<div class="pub-media"><img src="{{ $event->coverUrl() }}" alt="{{ $event->title }} event cover" loading="lazy"></div>@endif
                    <div class="pub-card-meta"><span class="pub-pill gold">{{ $event->category }}</span><span class="pub-pill">{{ $event->starts_at->format('D, j M') }}</span></div>
                    <h3>{{ $event->title }}</h3>
                    <p>{{ $event->venue }} · {{ $event->starts_at->format('g:i A') }}</p>
                </a>
            @empty
                <div class="pub-empty" style="grid-column:1/-1">No upcoming public events are currently listed for {{ $university->displayName() }}. We do not invent events; new genuine listings will appear here.</div>
            @endforelse
        </div>
    </div>
</section>

<section class="pub-section">
    <div class="lp-container">
        <div class="lp-section-head" style="margin-bottom:1.5rem">
            <div>
                <p class="lp-kicker">Marketplace</p>
                <h2>Active student listings</h2>
            </div>
            <a href="{{ route('public.universities.marketplace', $university) }}" class="lp-btn lp-btn-outline">View marketplace</a>
        </div>
        <div class="pub-grid pub-grid-3">
            @forelse($listings as $listing)
                <a class="pub-card" href="{{ route('public.marketplace.show', $listing) }}">
                    @if($listing->imageUrl($listing->firstImage()))<div class="pub-media"><img src="{{ $listing->imageUrl($listing->firstImage()) }}" alt="{{ $listing->title }} listing photo" loading="lazy"></div>@endif
                    <div class="pub-card-meta"><span class="pub-pill gold">{{ $listing->category }}</span><span class="pub-pill">KSh {{ number_format((float) $listing->price) }}{{ $listing->priceSuffix() }}</span></div>
                    <h3>{{ $listing->title }}</h3>
                    <p>{{ \Illuminate\Support\Str::limit($listing->description, 110) }}</p>
                </a>
            @empty
                <div class="pub-empty" style="grid-column:1/-1">No active public listings are currently available for {{ $university->displayName() }}.</div>
            @endforelse
        </div>
    </div>
</section>

<section class="pub-section">
    <div class="lp-container">
        <div class="lp-section-head" style="margin-bottom:1.5rem">
            <div>
                <p class="lp-kicker">Study together</p>
                <h2>Public study groups</h2>
            </div>
        </div>
        <div class="pub-grid pub-grid-3">
            @forelse($groups as $group)
                <div class="pub-card">
                    <div class="pub-card-meta"><span class="pub-pill gold">{{ $group->course ?: 'Study group' }}</span><span class="pub-pill">{{ $group->members_count }} members</span></div>
                    <h3>{{ $group->name }}</h3>
                    <p>{{ \Illuminate\Support\Str::limit($group->description, 140) }}</p>
                    <a href="{{ route('register') }}" style="font-weight:800;color:#0B3D3A">Join UniLife to participate →</a>
                </div>
            @empty
                <div class="pub-empty" style="grid-column:1/-1">No public study groups are currently listed for {{ $university->displayName() }}.</div>
            @endforelse
        </div>
    </div>
</section>
@endsection
