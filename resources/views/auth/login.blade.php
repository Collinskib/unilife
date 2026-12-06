<x-guest-layout>
    <h1 class="text-xl font-extrabold text-center">Welcome back</h1>
    <p class="text-sm text-uni-ink/60 text-center mb-5">Log in to your campus life</p>
    <x-auth-session-status class="mb-4" :status="session('status')" />
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="block mt-1 w-full rounded-xl" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>
        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" class="block mt-1 w-full rounded-xl" type="password" name="password" required />
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>
        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2 text-uni-ink/70"><input type="checkbox" name="remember" checked class="rounded text-uni-teal"> Remember me</label>
            @if (Route::has('password.request'))<a href="{{ route('password.request') }}" class="text-uni-teal font-semibold hover:underline">Forgot password?</a>@endif
        </div>
        <button class="w-full bg-uni-gold hover:bg-uni-golddark text-uni-tealdeep font-extrabold py-3 rounded-full transition">Log in</button>
        <p class="text-center text-sm text-uni-ink/60">New here? <a href="{{ route('register') }}" class="font-bold text-uni-teal hover:underline">Create an account</a></p>
    </form>
    <x-google-button />
    <x-apple-button />
</x-guest-layout>
