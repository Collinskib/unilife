<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>UniLife Kenya – Connect, Discover and Enjoy Campus Life</title>
    <meta name="description" content="Discover campus events, connect with university students, buy and sell student essentials, and find study communities with UniLife Kenya.">
    <link rel="canonical" href="{{ url('/') }}">
    <meta name="theme-color" content="#6755E8">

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
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    <link rel="preload" as="image" href="{{ asset('images/landing/hero.jpg') }}">
    @vite(['resources/css/landing.css', 'resources/js/app.js'])
</head>
<body class="lp antialiased">

{{-- ================= NAV ================= --}}
<header class="lp-nav" x-data="{ m: false }">
    <div class="lp-container lp-nav-inner">
        <a class="lp-logo" href="{{ url('/') }}" aria-label="UniLife home">
            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3 1.5 8.25 12 13.5l8.25-4.125v5.25H22.5V8.25L12 3zM5 13.5V18c0 1.66 3.13 3 7 3s7-1.34 7-3v-4.5l-7 3.5-7-3.5z"/></svg>
            <b>Uni<span>Life</span></b>
        </a>
        <nav class="lp-links" aria-label="Primary">
            <a href="#features">Discover</a>
            <a href="#events">Events</a>
            <a href="#market">Marketplace</a>
            <a href="#study">Study</a>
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
        <a href="#features" @click="m=false">Discover</a>
        <a href="#events" @click="m=false">Events</a>
        <a href="#market" @click="m=false">Marketplace</a>
        <a href="#study" @click="m=false">Study</a>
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
                <img src="{{ asset('images/landing/hero.jpg') }}" alt="University students together on campus" width="1920" height="1249" fetchpriority="high">
            </div>

            {{-- Floating feature previews --}}
            <div class="lp-float lp-float-1">
                <div class="lp-fcard">
                    <span class="ic" style="background:#6755E8">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    </span>
                    <span><b>Campus concert</b><small>Fri · Main grounds · Free</small></span>
                    <span class="tag">RSVP</span>
                </div>
            </div>
            <div class="lp-float lp-float-2">
                <div class="lp-fcard">
                    <span class="lp-avatar" style="background:#0f9d76">AO</span>
                    <span><b>Achieng O.</b><small>Computer Science · Year 3</small></span>
                    <span class="tag">Follow</span>
                </div>
            </div>
            <div class="lp-float lp-float-3">
                <div class="lp-fcard">
                    <span class="ic" style="background:#FFB84D;color:#17152B">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18M16 10a4 4 0 0 1-8 0"/></svg>
                    </span>
                    <span><b>TI-84 Plus calculator</b><small>Engineering block · KES 3,500</small></span>
                    <span class="tag">Message</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ================= FEATURES ================= --}}
<section class="lp-section" id="features" style="background:#FBFAFF">
    <div class="lp-container lp-center">
        <p class="lp-kicker">What you can do</p>
        <h2 class="lp-h2">Everything happening on campus, in one place.</h2>
        <p class="lp-sub">UniLife isn't another app to scroll — it's where your university actually lives online.</p>
    </div>
    <div class="lp-container">
        <div class="lp-features">
            <article class="lp-card" id="events">
                <div class="ph"><img src="{{ asset('images/landing/class.jpg') }}" alt="Students gathered on campus" width="1600" height="1082" loading="lazy"></div>
                <div class="body">
                    <span class="num" style="background:#6755E8">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    </span>
                    <h3>Campus Events</h3>
                    <p>Discover events, meetups, seminars and activities happening around your university.</p>
                </div>
            </article>
            <article class="lp-card" id="people">
                <div class="ph"><img src="{{ asset('images/landing/friends.jpg') }}" alt="Students laughing together outdoors" width="1600" height="1067" loading="lazy"></div>
                <div class="body">
                    <span class="num" style="background:#0f9d76">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </span>
                    <h3>Find Your People</h3>
                    <p>Discover and connect with other students in your university community.</p>
                </div>
            </article>
            <article class="lp-card" id="market">
                <div class="ph"><img src="{{ asset('images/landing/books.jpg') }}" alt="Textbooks and study materials" width="1200" height="1800" loading="lazy"></div>
                <div class="body">
                    <span class="num" style="background:#FFB84D;color:#17152B">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18M16 10a4 4 0 0 1-8 0"/></svg>
                    </span>
                    <h3>Student Marketplace</h3>
                    <p>Discover textbooks, electronics and other useful items within your student community.</p>
                </div>
            </article>
            <article class="lp-card" id="study">
                <div class="ph"><img src="{{ asset('images/landing/study.jpg') }}" alt="Students studying together outdoors" width="1600" height="1067" loading="lazy"></div>
                <div class="body">
                    <span class="num" style="background:#17152B">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V2H6.5A2.5 2.5 0 0 0 4 4.5v15z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/></svg>
                    </span>
                    <h3>Study Together</h3>
                    <p>Discover study groups, exchange knowledge and learn with other students.</p>
                </div>
            </article>
        </div>
    </div>
</section>

{{-- ================= APP SHOWCASE ================= --}}
<section class="lp-section" id="app">
    <div class="lp-container lp-center">
        <p class="lp-kicker">Inside UniLife</p>
        <h2 class="lp-h2">Your university. Your community. Your UniLife.</h2>
        <p class="lp-sub">One app for everything campus — here's what it actually looks like.</p>
    </div>
    <div class="lp-container">
        <div class="lp-phones">
            <figure class="lp-phone">
                <div class="screen"><div class="shot"><img src="{{ asset('images/landing/shots/events.jpg') }}" alt="UniLife events discovery screen" width="390" height="844" loading="lazy"></div></div>
                <figcaption><b>Events</b><small>Discover what's on</small></figcaption>
            </figure>
            <figure class="lp-phone">
                <div class="screen"><div class="shot"><img src="{{ asset('images/landing/shots/people.jpg') }}" alt="UniLife student discovery screen" width="390" height="844" loading="lazy"></div></div>
                <figcaption><b>People</b><small>Meet your campus</small></figcaption>
            </figure>
            <figure class="lp-phone">
                <div class="screen"><div class="shot"><img src="{{ asset('images/landing/shots/sell.jpg') }}" alt="UniLife marketplace screen" width="390" height="844" loading="lazy"></div></div>
                <figcaption><b>Marketplace</b><small>Buy & sell essentials</small></figcaption>
            </figure>
            <figure class="lp-phone">
                <div class="screen"><div class="shot"><img src="{{ asset('images/landing/shots/study.jpg') }}" alt="UniLife study groups screen" width="390" height="844" loading="lazy"></div></div>
                <figcaption><b>Study</b><small>Groups & Q&amp;A</small></figcaption>
            </figure>
        </div>
    </div>
</section>

{{-- ================= STORY ================= --}}
<section class="lp-story" id="stories">
    <div class="bg"><img src="{{ asset('images/landing/campus.jpg') }}" alt="Students walking together across campus" width="1600" height="2400" loading="lazy"></div>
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
<section class="lp-section" id="how" style="background:#FBFAFF">
    <div class="lp-container lp-center">
        <p class="lp-kicker">Getting started</p>
        <h2 class="lp-h2">Getting started is easy.</h2>
        <p class="lp-sub">Three steps between you and your campus community.</p>
    </div>
    <div class="lp-container">
        <div class="lp-steps">
            <div class="lp-step">
                <div class="n">01</div>
                <h3>Create your account</h3>
                <p>Sign up with your email or Google in under a minute, then tell us your university so we can connect you to your campus.</p>
            </div>
            <div class="lp-step">
                <div class="n">02</div>
                <h3>Discover your campus</h3>
                <p>Browse events, students, listings and study groups happening around your university — all in one feed.</p>
            </div>
            <div class="lp-step">
                <div class="n">03</div>
                <h3>Get involved</h3>
                <p>RSVP to events, follow classmates, join study groups, chat and buy or sell what you need. Your campus experience starts here.</p>
            </div>
        </div>
    </div>
</section>

{{-- ================= COMMUNITY / TRUST ================= --}}
<section class="lp-section lp-community" id="community">
    <div class="lp-container">
        <div class="lp-center">
            <p class="lp-kicker">Trust &amp; safety</p>
            <h2 class="lp-h2">A community built around campus life.</h2>
            <p class="lp-sub">UniLife is designed for students, by students — with the tools to keep campus interactions safe and respectful.</p>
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
                <div><b>You control your profile</b><p>Choose what you share — your profile, photo and details are yours, and you can update or remove them anytime.</p></div>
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
                <div><b>Clear community guidelines</b><p>UniLife has rules for respectful behaviour — read our <a href="{{ route('terms') }}" style="color:#6755E8;font-weight:600">Terms</a> and <a href="{{ route('privacy') }}" style="color:#6755E8;font-weight:600">Privacy Policy</a> any time.</p></div>
            </div>
        </div>
    </div>
</section>

{{-- ================= FAQ ================= --}}
<section class="lp-section" id="faq">
    <div class="lp-container lp-center">
        <p class="lp-kicker">Questions</p>
        <h2 class="lp-h2">Frequently asked questions</h2>
    </div>
    <div class="lp-container">
        <div class="lp-faq" x-data="{ open: 0 }">
            @php
            $faqs = [
                ['What is UniLife?', 'UniLife is a community app for Kenyan university students. It brings campus events, student discovery, a marketplace and study groups into one place — so you can find your people and make the most of university life.'],
                ['Who can join?', 'UniLife is built for university students in Kenya. Create a free account with your email or Google, add your university and course, and you\'re part of your campus community.'],
                ['Is UniLife free?', 'Yes — joining and using UniLife is completely free.'],
                ['Can I connect with students from other universities?', 'UniLife is organised around your university community, so you mostly discover students from your own campus. Some events are open to students from all universities, and you can always browse beyond your campus when you want to.'],
                ['How do I discover campus events?', 'The Events feed shows what\'s happening around your university — with search, filters and scopes for your campus or everywhere. You can RSVP, save events and join the event chat.'],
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
<section class="lp-section lp-final" id="join" style="padding-top:0">
    <div class="lp-container">
        <div class="panel">
            <p class="lp-kicker" style="color:#FFB84D">Ready when you are</p>
            <h2>Your Campus Experience Starts Here.</h2>
            <p>Don't just attend university. Be part of everything happening around you.</p>
            <div class="lp-ctas">
                <a href="{{ route('register') }}" class="lp-btn lp-btn-light lp-btn-lg">Join UniLife — It's Free</a>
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
                <a href="#events">Events</a>
                <a href="#market">Marketplace</a>
                <a href="#study">Study</a>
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

</body>
</html>
