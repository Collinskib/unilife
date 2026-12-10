@if(config('services.ga4.measurement_id'))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ config('services.ga4.measurement_id') }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @json(config('services.ga4.measurement_id')), { anonymize_ip: true });
        @if(session('seo_signup'))
            gtag('event', 'sign_up', { method: @json(session('seo_signup_method', 'email')) });
        @endif
    </script>
@endif
