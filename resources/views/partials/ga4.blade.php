@if(config('services.ga4.measurement_id'))
    <script>
        // Google Analytics loads only after cookie consent (see cookie-consent partial).
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        window.uniLoadAnalytics = function () {
            if (window.__uniGaLoaded) return;
            window.__uniGaLoaded = true;
            var s = document.createElement('script');
            s.async = true;
            s.src = 'https://www.googletagmanager.com/gtag/js?id={{ config('services.ga4.measurement_id') }}';
            document.head.appendChild(s);
            gtag('js', new Date());
            gtag('config', @json(config('services.ga4.measurement_id')), { anonymize_ip: true });
            @if(session('seo_signup'))
                gtag('event', 'sign_up', { method: @json(session('seo_signup_method', 'email')) });
            @endif
        };
        if (localStorage.getItem('uni-cookie-consent') === 'accepted') {
            window.uniLoadAnalytics();
        }
    </script>
@endif
