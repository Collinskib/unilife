<x-guest-layout title="Log in">
    <h1 class="text-xl font-extrabold text-center">Welcome back</h1>
    <p class="text-sm text-uni-ink/70 text-center mb-5">Log in to your campus life</p>
    <x-auth-session-status class="mb-4" :status="session('status')" />
    @if(session('url.intended') && ! session('status'))
        @php
            $intended = parse_url(session('url.intended'), PHP_URL_PATH) ?: '';
            $intendedLabel = match(true) {
                str_contains($intended, '/sell') => 'browse the marketplace',
                str_contains($intended, '/study') => 'open study groups',
                str_contains($intended, '/people') => 'find people',
                str_contains($intended, '/events') => 'see campus events',
                str_contains($intended, '/messages') => 'read your messages',
                str_contains($intended, '/plans') => 'see your plans',
                default => 'continue',
            };
        @endphp
        <p class="mb-4 text-sm bg-uni-gold/15 border border-uni-gold/40 text-uni-ink rounded-xl px-3 py-2">Log in to {{ $intendedLabel }} — we'll take you straight back.</p>
    @endif
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="block mt-1 w-full rounded-xl" type="email" name="email" :value="old('email')" required autofocus autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>
        <div>
            <x-input-label for="password" value="Password" />
            <div class="relative">
                <x-text-input id="password" class="block mt-1 w-full rounded-xl pr-16" type="password" name="password" required autocomplete="current-password" />
                <button type="button" id="pwToggle" class="absolute right-3 top-1/2 -translate-y-1/2 text-uni-teal font-semibold text-sm px-2 py-1">Show</button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>
        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2 text-uni-ink/70"><input type="checkbox" name="remember" checked class="rounded text-uni-teal"> Remember me</label>
            @if (Route::has('password.request'))<a href="{{ route('password.request') }}" class="text-uni-teal font-semibold hover:underline">Forgot password?</a>@endif
        </div>
        <button class="w-full bg-uni-gold hover:bg-uni-golddark text-uni-tealdeep font-extrabold py-3 rounded-full transition">Log in</button>
        <p class="text-center text-sm text-uni-ink/70">New here? <a href="{{ route('register') }}" class="font-bold text-uni-teal hover:underline">Create an account</a></p>
    </form>
    <x-google-button />
    <x-apple-button />
    <script>
        (function(){
            var pw=document.getElementById('password'),t=document.getElementById('pwToggle');
            t.addEventListener('click',function(){
                var show=pw.type==='password';
                pw.type=show?'text':'password';
                t.textContent=show?'Hide':'Show';
            });
        })();
    </script>
</x-guest-layout>
