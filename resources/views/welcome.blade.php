<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>UniLife Kenya – Connect, Discover and Enjoy Campus Life</title>
    <meta name="description" content="Discover campus events, connect with university students, buy and sell student essentials, and find study communities with UniLife Kenya.">
    <link rel="canonical" href="{{ url('/') }}">
    <meta name="theme-color" content="#0B3D3A">

    {{-- Open Graph / Twitter --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="UniLife">
    <meta property="og:title" content="UniLife Kenya – Campus Life Is Better Together">
    <meta property="og:description" content="Discover campus events, meet students who share your interests, buy and sell what you need, and find your next study partner. Your entire university experience, connected in one place.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('images/landing/hero.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="UniLife Kenya – Campus Life Is Better Together">
    <meta name="twitter:description" content="Discover campus events, connect with university students, buy and sell student essentials, and find study communities with UniLife Kenya.">
    <meta name="twitter:image" content="{{ asset('images/landing/hero.jpg') }}">

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="64x64" href="/favicon.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <script type="application/ld+json">{!! json_encode([
        '@'.'context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'UniLife',
        'url' => url('/'),
        'logo' => asset('favicon.png'),
    ], JSON_UNESCAPED_SLASHES) !!}</script>
    <script type="application/ld+json">{!! json_encode([
        '@'.'context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => 'UniLife',
        'url' => url('/'),
        'inLanguage' => 'en-KE',
    ], JSON_UNESCAPED_SLASHES) !!}</script>
    <link rel="preload" as="image" imagesrcset="{{ asset('images/landing/hero-480.webp') }} 480w, {{ asset('images/landing/hero-768.webp') }} 768w, {{ asset('images/landing/hero-1200.webp') }} 1200w, {{ asset('images/landing/hero-1600.webp') }} 1600w" imagesizes="(min-width: 1024px) 50vw, 100vw">
    @vite(['resources/css/landing.css', 'resources/js/app.js'])
    @include('partials.ga4')
</head>
<body class="lp antialiased">

{{-- ================= NAV ================= --}}
<header class="lp-nav" x-data="{ m: false }">
    <div class="lp-container lp-nav-inner">
        <a class="lp-logo" href="{{ url('/') }}" aria-label="UniLife home">
            <span class="lp-logo-chip"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3 1 9l11 6 9-4.91V17h2V9L12 3z"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg></span>
            <b>Uni<span>Life</span></b>
        </a>
        <nav class="lp-links" aria-label="Primary">
            <a href="{{ route('public.universities.index') }}">Universities</a>
            <a href="{{ route('public.guides.index') }}">Student guides</a>
            <a href="{{ route('public.events.index') }}">Events</a>
            <a href="{{ route('public.marketplace.index') }}">Marketplace</a>
            <a href="{{ route('public.tools.index') }}">Tools</a>
        </nav>
        <div class="lp-cta">
            <a href="{{ route('login') }}" class="lp-login">Log in</a>
            <a href="{{ route('register') }}" class="lp-btn lp-btn-primary" style="padding:.6rem 1.2rem">Join UniLife</a>
            <button class="lp-burger" @click="m = !m" :aria-expanded="m" aria-label="Menu">
                <svg x-show="!m" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="m" x-cloak width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </div>
    <div class="lp-mobile-menu" x-show="m" x-cloak>
        <a href="{{ route('public.universities.index') }}" @click="m=false">Universities</a>
        <a href="{{ route('public.guides.index') }}" @click="m=false">Student guides</a>
        <a href="{{ route('public.events.index') }}" @click="m=false">Events</a>
        <a href="{{ route('public.marketplace.index') }}" @click="m=false">Marketplace</a>
        <a href="{{ route('public.tools.index') }}" @click="m=false">Tools</a>
        <a href="{{ route('login') }}">Log in</a>
        <a href="{{ route('register') }}" class="lp-btn lp-btn-primary">Join UniLife — Free</a>
    </div>
</header>

{{-- ================= HERO ================= --}}
<section class="lp-hero">
    <div class="lp-container lp-hero-grid">
        <div>
            <span class="lp-eyebrow">For Kenyan university students</span>
            <h1 class="lp-h1">Campus Life Is Better <span class="grad">Together.</span></h1>
            <p class="lp-lede">Discover what's happening around your campus, meet students who share your interests, find your next study partner, and buy or sell what you need. Your entire university experience, connected in one place.</p>
            <div class="lp-ctas">
                <a href="{{ route('register') }}" class="lp-btn lp-btn-primary lp-btn-lg">Join UniLife — Free</a>
                <a href="#features" class="lp-btn lp-btn-ghost lp-btn-lg">Explore What You Can Do</a>
            </div>
            <div class="lp-proof">
                <span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    Free to join
                </span>
                <span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    Built for campus life
                </span>
                <span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    Email or Google sign-in
                </span>
            </div>
        </div>

        <div class="lp-hero-visual">
            <div class="lp-hero-frame">
                <picture>
                    <source type="image/webp" srcset="{{ asset('images/landing/hero-480.webp') }} 480w, {{ asset('images/landing/hero-768.webp') }} 768w, {{ asset('images/landing/hero-1200.webp') }} 1200w, {{ asset('images/landing/hero-1600.webp') }} 1600w" sizes="(min-width: 1024px) 50vw, 100vw">
                    <img src="{{ asset('images/landing/hero.jpg') }}" alt="University students together on campus" width="1920" height="1249" fetchpriority="high">
                </picture>
            </div>

            {{-- Floating feature previews --}}
            <div class="lp-float lp-float-1">
                <div class="lp-fcard">
                    <span class="ic" style="background:#0B3D3A">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    </span>
                    <span><b>Campus concert</b><small>Fri · Main grounds · Free</small></span>
                    <span class="tag">Join</span>
                </div>
            </div>
            <div class="lp-float lp-float-2">
                <div class="lp-fcard">
                    <span class="lp-avatar" style="background:#11504C">AO</span>
                    <span><b>Achieng O.</b><small>Computer Science · Year 3</small></span>
                    <span class="tag">Follow</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ================= PUBLIC EVENTS ================= --}}
@if(($landingEvents ?? collect())->isNotEmpty())
<section class="lp-section lp-events-public uni-reveal" id="campus-events">
    <div class="lp-container lp-events-head">
        <div>
            <p class="lp-kicker">Live campus events</p>
            <h2 class="lp-h2">See what's happening before you sign up.</h2>
            <p class="lp-sub">Browse real upcoming events from Kenyan campus communities. Open the details without an account, then join free when you're ready to attend.</p>
        </div>
        <a class="lp-events-all" href="{{ route('public.events.index') }}">
            Browse all events
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
        </a>
    </div>
    <div class="lp-container">
        <div class="lp-event-grid">
            @foreach($landingEvents as $event)
                <a class="lp-event-card" href="{{ route('public.events.show', $event) }}">
                    <div class="lp-event-media {{ $event->coverUrl() ? '' : 'is-fallback' }}">
                        @if($event->coverUrl())
                            <img src="{{ $event->coverUrl() }}" alt="" loading="lazy">
                        @else
                            <span class="lp-event-fallback-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                            </span>
                        @endif
                        <span class="lp-event-price">{{ $event->is_paid ? 'KSh '.number_format((float) $event->price) : 'Free' }}</span>
                    </div>
                    <div class="lp-event-body">
                        <time class="lp-event-date" datetime="{{ $event->starts_at->toIso8601String() }}">
                            <span>{{ $event->starts_at->format('D') }}</span>
                            <b>{{ $event->starts_at->format('j M') }}</b>
                            <small>{{ $event->starts_at->format('g:i A') }}</small>
                        </time>
                        <div class="lp-event-copy">
                            <div class="lp-event-tags">
                                <span>{{ $event->category }}</span>
                                <span>{{ $event->attendees_count }} going</span>
                            </div>
                            <h3>{{ $event->title }}</h3>
                            <p>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                {{ $event->venue }}@if($event->university) · {{ $event->university->displayName() }}@endif
                            </p>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="lp-events-note">
            <span>Event details are open to everyone. Attending, event chat and organizer tools are inside the free app.</span>
            <a href="{{ route('register') }}">Join free to attend</a>
        </div>
    </div>
</section>
@endif

{{-- ================= FEATURES ================= --}}
<section class="lp-section uni-reveal" id="features" style="background:rgba(255,255,255,.03)">
    <div class="lp-container lp-center">
        <p class="lp-kicker">What you can do</p>
        <h2 class="lp-h2">Everything happening on campus, in one place.</h2>
        <p class="lp-sub">Everything about student life on your campus, in one app.</p>
    </div>
    <div class="lp-container">
        <div class="lp-features">
            <a class="lp-card" id="events" href="{{ route('public.events.index') }}">
                <div class="ph"><picture>
                    <source type="image/webp" srcset="{{ asset('images/landing/class-480.webp') }} 480w, {{ asset('images/landing/class-768.webp') }} 768w" sizes="(max-width: 700px) 100vw, 400px">
                    <img src="{{ asset('images/landing/class.jpg') }}" alt="Students gathered on campus" width="1600" height="1082" loading="lazy">
                </picture></div>
                <div class="body">
                    <h3>Campus Events</h3>
                    <p>Discover events, meetups, seminars and activities happening around your university.</p>
                </div>
            </a>
            <a class="lp-card" id="people" href="{{ route('people.index') }}">
                <div class="ph"><picture>
                    <source type="image/webp" srcset="{{ asset('images/landing/friends-480.webp') }} 480w, {{ asset('images/landing/friends-768.webp') }} 768w" sizes="(max-width: 700px) 100vw, 400px">
                    <img src="{{ asset('images/landing/friends.jpg') }}" alt="Students laughing together outdoors" width="1600" height="1067" loading="lazy">
                </picture></div>
                <div class="body">
                    <h3>Find Your People</h3>
                    <p>Discover and connect with other students in your university community.</p>
                </div>
            </a>
            <a class="lp-card" id="market" href="{{ route('listings.index') }}">
                <div class="ph"><picture>
                    <source type="image/webp" srcset="{{ asset('images/landing/books-480.webp') }} 480w, {{ asset('images/landing/books-768.webp') }} 768w" sizes="(max-width: 700px) 100vw, 400px">
                    <img src="{{ asset('images/landing/books.jpg') }}" alt="Textbooks and study materials" width="1200" height="1800" loading="lazy">
                </picture></div>
                <div class="body">
                    <h3>Student Marketplace</h3>
                    <p>Discover textbooks, electronics and other useful items within your student community.</p>
                </div>
            </a>
            <a class="lp-card" id="study" href="{{ route('study.index') }}">
                <div class="ph"><picture>
                    <source type="image/webp" srcset="{{ asset('images/landing/study-480.webp') }} 480w, {{ asset('images/landing/study-768.webp') }} 768w" sizes="(max-width: 700px) 100vw, 400px">
                    <img src="{{ asset('images/landing/study.jpg') }}" alt="Students studying together outdoors" width="1600" height="1067" loading="lazy">
                </picture></div>
                <div class="body">
                    <h3>Study Together</h3>
                    <p>Discover study groups, exchange knowledge and learn with other students.</p>
                </div>
            </a>
        </div>
    </div>
</section>

{{-- ================= APP SHOWCASE ================= --}}
<section class="lp-section uni-reveal" id="app">
    <div class="lp-container lp-center">
        <p class="lp-kicker">Inside UniLife</p>
        <h2 class="lp-h2">Your university. Your community. Your UniLife.</h2>
        <p class="lp-sub">Here's what it looks like inside the app.</p>
    </div>
    <div class="lp-container">
        <div class="lp-phones">
            <figure class="lp-phone">
                <div class="screen"><div class="shot"><img src="{{ asset('images/landing/shots/events.webp') }}" alt="UniLife events discovery screen" width="390" height="844" loading="lazy"></div></div>
                <figcaption><b>Events</b><small>Discover what's on</small></figcaption>
            </figure>
            <figure class="lp-phone">
                <div class="screen"><div class="shot"><img src="{{ asset('images/landing/shots/people.webp') }}" alt="UniLife student discovery screen" width="390" height="844" loading="lazy"></div></div>
                <figcaption><b>People</b><small>Meet your campus</small></figcaption>
            </figure>
            <figure class="lp-phone">
                <div class="screen"><div class="shot"><img src="{{ asset('images/landing/shots/sell.webp') }}" alt="UniLife marketplace screen" width="390" height="844" loading="lazy"></div></div>
                <figcaption><b>Marketplace</b><small>Buy & sell essentials</small></figcaption>
            </figure>
            <figure class="lp-phone">
                <div class="screen"><div class="shot"><img src="{{ asset('images/landing/shots/study.webp') }}" alt="UniLife study groups screen" width="390" height="844" loading="lazy"></div></div>
                <figcaption><b>Study</b><small>Groups & Q&amp;A</small></figcaption>
            </figure>
        </div>
    </div>
</section>

{{-- ================= STORY ================= --}}
<section class="lp-story uni-reveal" id="stories">
    <div class="bg"><picture>
        <source type="image/webp" srcset="{{ asset('images/landing/campus-768.webp') }} 768w, {{ asset('images/landing/campus-1200.webp') }} 1200w, {{ asset('images/landing/campus-1600.webp') }} 1600w" sizes="100vw">
        <img src="{{ asset('images/landing/campus.jpg') }}" alt="Students walking together across campus" width="1600" height="2400" loading="lazy">
    </picture></div>
    <div class="lp-container inner">
        <p class="lp-kicker">Why UniLife</p>
        <h2 class="lp-h2">University Is More Than Just Lectures.</h2>
        <p>It's the friendships you make, the events you attend, the opportunities you discover and the memories you create. UniLife helps bring all those experiences closer together.</p>
        <div class="lp-ctas" style="margin-top:2rem">
            <a href="{{ route('register') }}" class="lp-btn lp-btn-light lp-btn-lg">Join UniLife — Free</a>
        </div>
    </div>
</section>

{{-- ================= HOW IT WORKS ================= --}}
<section class="lp-section uni-reveal" id="how" style="background:rgba(255,255,255,.03)">
    <div class="lp-container lp-center">
        <p class="lp-kicker">Getting started</p>
        <h2 class="lp-h2">Getting started is easy.</h2>
        <p class="lp-sub">Three steps and you're in.</p>
    </div>
    <div class="lp-container">
        <div class="lp-steps">
            <div class="lp-step">
                <div class="n">01</div>
                <h3>Create your account</h3>
                <p>Sign up with your email or Google, tell us your university, and you're in.</p>
            </div>
            <div class="lp-step">
                <div class="n">02</div>
                <h3>Discover your campus</h3>
                <p>Events, classmates, listings and study groups for your campus, all in one feed.</p>
            </div>
            <div class="lp-step">
                <div class="n">03</div>
                <h3>Get involved</h3>
                <p>Join events, follow people, join a study group, sell your old textbooks. That's the idea.</p>
            </div>
        </div>
    </div>
</section>

{{-- ================= COMMUNITY / TRUST ================= --}}
<section class="lp-section lp-community uni-reveal" id="community">
    <div class="lp-container">
        <div class="lp-center">
            <p class="lp-kicker">Trust &amp; safety</p>
            <h2 class="lp-h2">A community built around campus life.</h2>
            <p class="lp-sub">A few things that keep campus interactions safe and respectful.</p>
        </div>
        <div class="lp-points">
            <div class="lp-point">
                <span class="ic">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
                </span>
                <div><b>Your university, your community</b><p>Events and people are organised around your campus, so you're always discovering what's relevant to you.</p></div>
            </div>
            <div class="lp-point">
                <span class="ic">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </span>
                <div><b>You control your profile</b><p>Choose what you share. Your profile, photo and details are yours, and you can change or remove them anytime.</p></div>
            </div>
            <div class="lp-point">
                <span class="ic">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
                </span>
                <div><b>Report &amp; block</b><p>Don't connect with someone? Block them in one tap. See something wrong? Report it and our team reviews every report.</p></div>
            </div>
            <div class="lp-point">
                <span class="ic">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </span>
                <div><b>Clear community guidelines</b><p>UniLife has rules for respectful behaviour. Read our <a href="{{ route('terms') }}" style="color:#F5B800;font-weight:600">Terms</a> and <a href="{{ route('privacy') }}" style="color:#F5B800;font-weight:600">Privacy Policy</a> any time.</p></div>
            </div>
        </div>
    </div>
</section>

{{-- ================= FAQ ================= --}}
<section class="lp-section uni-reveal" id="faq">
    <div class="lp-container lp-center">
        <p class="lp-kicker">Questions</p>
        <h2 class="lp-h2">Frequently asked questions</h2>
    </div>
    <div class="lp-container">
        <div class="lp-faq" x-data="{ open: 0 }">
            @php
            $faqs = [
                ['What is UniLife?', 'UniLife is a community app for Kenyan university students. It puts campus events, other students, a marketplace and study groups in one place, so you can find your people and make the most of university.'],
                ['Who can join?', 'UniLife is built for university students in Kenya. Create a free account with your email or Google, add your university and course, and you\'re part of your campus community.'],
                ['Is UniLife free?', 'Yes. Joining and using UniLife is free.'],
                ['Can I connect with students from other universities?', 'UniLife is organised around your university, so you mostly see students from your own campus. Some events are open to everyone, and you can always look beyond your campus.'],
                ['How do I discover campus events?', 'The Events feed shows what\'s happening around your university, with search and filters for your campus or everywhere. You can join events, save them and open the event chat.'],
                ['Can I buy and sell items?', 'Yes. The Marketplace lets students list textbooks, electronics and other essentials, chat with buyers and sellers, and mark items as sold.'],
                ['How do I join study groups?', 'The Study section has study groups you can join and leave, plus a Q&amp;A area where students ask and answer each other\'s questions.'],
                ['How is my information protected?', 'Your profile is only as public as you make it, you can block or report anyone who makes you uncomfortable, and our team reviews reports. Read our <a href="'.route('privacy').'">Privacy Policy</a> for the full details.'],
            ];
            @endphp
            @foreach($faqs as $i => [$q, $a])
            <div class="lp-faq-item" :class="{ open: open === {{ $i }} }">
                <button class="lp-faq-q" @click="open = open === {{ $i }} ? -1 : {{ $i }}" :aria-expanded="open === {{ $i }}">
                    {{ $q }}
                    <span class="chev"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></span>
                </button>
                <div class="lp-faq-a"><div><p>{!! $a !!}</p></div></div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ================= FINAL CTA ================= --}}
<section class="lp-section lp-final uni-reveal" id="join" style="padding-top:0">
    <div class="lp-container">
        <div class="panel">
            <p class="lp-kicker" style="color:#08302E">Ready when you are</p>
            <h2>Your Campus Experience Starts Here.</h2>
            <p>Don't just attend university. Be part of everything happening around you.</p>
            <div class="lp-ctas">
                <a href="{{ route('register') }}" class="lp-btn lp-btn-ink lp-btn-lg">Join UniLife — It's Free</a>
            </div>
        </div>
    </div>
</section>

{{-- ================= FOOTER ================= --}}
<footer class="lp-footer">
    <div class="lp-container">
        <div class="cols">
            <div>
                <a class="brandline" href="{{ url('/') }}">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3 1.5 8.25 12 13.5l8.25-4.125v5.25H22.5V8.25L12 3zM5 13.5V18c0 1.66 3.13 3 7 3s7-1.34 7-3v-4.5l-7 3.5-7-3.5z"/></svg>
                    UniLife
                </a>
                <p class="desc">Connect. Discover. Belong. The community platform for Kenyan university students.</p>
            </div>
            <div>
                <h4>Explore</h4>
                <a href="#features">Discover</a>
                <a href="{{ route('public.events.index') }}">Events</a>
                <a href="{{ route('listings.index') }}">Marketplace</a>
                <a href="{{ route('study.index') }}">Study</a>
                <a href="#faq">FAQ</a>
            </div>
            <div>
                <h4>Account</h4>
                <a href="{{ route('register') }}">Join UniLife</a>
                <a href="{{ route('login') }}">Log in</a>
            </div>
            <div>
                <h4>Legal &amp; Contact</h4>
                <a href="{{ route('privacy') }}">Privacy Policy</a>
                <a href="{{ route('terms') }}">Terms &amp; Conditions</a>
                <a href="mailto:collinskibowen@gmail.com">collinskibowen@gmail.com</a>
            </div>
        </div>
        <div class="base">
            <span>© {{ date('Y') }} UniLife. Made for Kenyan campuses.</span>
            <span>Photography: <a href="https://www.pexels.com" target="_blank" rel="noopener" style="display:inline;padding:0">Pexels</a></span>
        </div>
    </div>
</footer>

@include('partials.ui-extras')

</body>
</html>
