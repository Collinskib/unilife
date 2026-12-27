@if(config('services.ga4.measurement_id'))
<div id="uni-cookie-banner" hidden
     style="position:fixed;left:var(--uni-cookie-left,0);right:0;bottom:var(--uni-cookie-bottom,0);z-index:70;background:#08302E;color:#fff;border-top:1px solid rgba(255,255,255,.15);padding:.9rem 1rem;box-shadow:0 -8px 30px rgba(0,0,0,.3)">
    <div style="max-width:60rem;margin:0 auto;display:flex;flex-wrap:wrap;align-items:center;gap:.75rem">
        <p style="margin:0;flex:1;min-width:240px;font-size:.85rem;line-height:1.5;color:rgba(255,255,255,.85)">
            We use cookies for analytics, to understand how UniLife is used.
            See our <a href="{{ route('privacy') }}" style="color:#F5B800;font-weight:700">privacy policy</a>.
        </p>
        <div style="display:flex;gap:.5rem">
            <button type="button" id="uni-cookie-decline"
                    style="border:1px solid rgba(255,255,255,.3);background:transparent;color:#fff;border-radius:999px;padding:.5rem 1.1rem;font-size:.85rem;font-weight:700;cursor:pointer">Decline</button>
            <button type="button" id="uni-cookie-accept"
                    style="border:0;background:#F5B800;color:#08302E;border-radius:999px;padding:.5rem 1.1rem;font-size:.85rem;font-weight:800;cursor:pointer">Accept</button>
        </div>
    </div>
</div>
<script>
    (function () {
        var banner = document.getElementById('uni-cookie-banner');
        if (!banner || localStorage.getItem('uni-cookie-consent')) return;
        banner.hidden = false;
        function choose(v) {
            localStorage.setItem('uni-cookie-consent', v);
            banner.hidden = true;
            if (v === 'accepted' && window.uniLoadAnalytics) window.uniLoadAnalytics();
        }
        document.getElementById('uni-cookie-accept').addEventListener('click', function () { choose('accepted'); });
        document.getElementById('uni-cookie-decline').addEventListener('click', function () { choose('declined'); });
    })();
</script>
@endif
