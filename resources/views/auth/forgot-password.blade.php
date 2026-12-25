<x-guest-layout title="Reset your password">
    <h1 class="text-xl font-extrabold text-center">Reset your password</h1>
    <p class="text-sm text-uni-ink/70 text-center mb-5">Enter your email and we'll send you a link to choose a new password.</p>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="block mt-1 w-full rounded-xl" type="email" name="email" :value="old('email')" required autofocus autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>
        <button class="w-full bg-uni-gold hover:bg-uni-golddark text-uni-tealdeep font-extrabold py-3 rounded-full transition">Email reset link</button>
        <p class="text-center text-sm text-uni-ink/70"><a href="{{ route('login') }}" class="font-bold text-uni-teal hover:underline">← Back to login</a></p>
    </form>
</x-guest-layout>
