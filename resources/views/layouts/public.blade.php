@php
    $pageTitle = $title ?? 'UniLife Kenya';
    $pageDescription = $metaDescription ?? 'UniLife connects Kenyan university students with campus events, student guides, study communities, marketplace listings and practical student tools.';
    $pageCanonical = $canonical ?? url()->current();
    $pageRobots = $robots ?? 'index,follow,max-image-preview:large';
    $pageImage = $ogImage ?? asset('images/landing/hero.jpg');
    $pageBreadcrumbs = $breadcrumbs ?? [];
    $pageSchema = $schema ?? [];
    $pageSchema[] = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'UniLife',
        'url' => url('/'),
        'logo' => asset('favicon.png'),
    ];
    if (($pageCanonical ?? '') === url('/')) {
        $pageSchema[] = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'UniLife',
            'url' => url('/'),
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="en-KE">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="robots" content="{{ $pageRobots }}">
    <link rel="canonical" href="{{ $pageCanonical }}">
    <meta name="theme-color" content="#0B3D3A">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:site_name" content="UniLife">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $pageCanonical }}">
    <meta property="og:image" content="{{ $pageImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $pageImage }}">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="64x64" href="/favicon.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="preload" href="/fonts/figtree-latin.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/landing.css', 'resources/css/public-seo.css', 'resources/js/app.js'])
    @foreach($pageSchema as $schemaItem)
        <script type="application/ld+json">{!! json_encode($schemaItem, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endforeach
    @include('partials.ga4')
</head>
<body class="lp antialiased pub-body">
<header class="lp-nav" x-data="{ m: false }">
    <div class="lp-container lp-nav-inner">
        <a class="lp-logo" href="{{ url('/') }}" aria-label="UniLife home">
            <span class="lp-logo-chip"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3 1 9l11 6 9-4.91V17h2V9L12 3z"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg></span>
            <b>Uni<span>Life</span></b>
        </a>
        <nav class="lp-links" aria-label="Public navigation">
            <a href="{{ route('public.universities.index') }}">Universities</a>
            <a href="{{ route('public.guides.index') }}">Student guides</a>
            <a href="{{ route('public.events.index') }}">Events</a>
            <a href="{{ route('public.marketplace.index') }}">Marketplace</a>
            <a href="{{ route('public.tools.index') }}">Tools</a>
        </nav>
        <div class="lp-cta">
            @auth
                <a href="{{ route('events.index') }}" class="lp-btn lp-btn-primary" style="padding:.6rem 1.2rem">Open app</a>
            @else
                <a href="{{ route('login') }}" class="lp-login">Log in</a>
                <a href="{{ route('register') }}" class="lp-btn lp-btn-primary" style="padding:.6rem 1.2rem">Join UniLife</a>
            @endauth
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
        @auth
            <a href="{{ route('events.index') }}" class="lp-btn lp-btn-primary">Open app</a>
        @else
            <a href="{{ route('login') }}">Log in</a>
            <a href="{{ route('register') }}" class="lp-btn lp-btn-primary">Join UniLife — Free</a>
        @endauth
    </div>
</header>

@if(count($pageBreadcrumbs))
    <nav class="pub-breadcrumbs" aria-label="Breadcrumb">
        <div class="lp-container">
            @foreach($pageBreadcrumbs as $crumb)
                @if(isset($crumb['url']) && ! $loop->last)
                    <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a><span aria-hidden="true">›</span>
                @else
                    <span aria-current="page">{{ $crumb['label'] }}</span>
                @endif
            @endforeach
        </div>
    </nav>
@endif

<main>
    @yield('content')
</main>

<footer class="pub-footer">
    <div class="lp-container pub-footer-grid">
        <div>
            <a class="lp-logo" href="{{ url('/') }}" aria-label="UniLife home">
                <span class="lp-logo-chip"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3 1 9l11 6 9-4.91V17h2V9L12 3z"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg></span>
                <b>Uni<span>Life</span></b>
            </a>
            <p>Campus life, student knowledge and practical tools for Kenyan university students.</p>
        </div>
        <div>
            <h2>Explore</h2>
            <a href="{{ route('public.universities.index') }}">Universities</a>
            <a href="{{ route('public.guides.index') }}">Student guides</a>
            <a href="{{ route('public.events.index') }}">Campus events</a>
            <a href="{{ route('public.marketplace.index') }}">Student marketplace</a>
        </div>
        <div>
            <h2>Tools</h2>
            <a href="{{ route('public.tools.show', 'student-budget-calculator') }}">Budget calculator</a>
            <a href="{{ route('public.tools.show', 'study-timetable-generator') }}">Study timetable generator</a>
            <a href="{{ route('public.tools.show', 'campus-event-planner') }}">Campus event planner</a>
            <a href="{{ route('public.tools.show', 'student-accommodation-comparison') }}">Accommodation comparison</a>
        </div>
        <div>
            <h2>Legal</h2>
            <a href="{{ route('privacy') }}">Privacy policy</a>
            <a href="{{ route('terms') }}">Terms of use</a>
            <a href="{{ route('child-safety') }}">Child safety</a>
        </div>
    </div>
    <div class="lp-container pub-footer-bottom">© {{ date('Y') }} UniLife. Built for Kenyan university students.</div>
</footer>
@include('partials.cookie-consent')
</body>
</html>
