<x-legal title="Delete your account">
    <p>You can delete your UniLife account and the data attached to it at any time. Here is how:</p>

    <h2>On the website</h2>
    <ol>
        <li>Log in at <a href="{{ url('/') }}">unilife.co.ke</a>.</li>
        <li>Open <strong>Profile</strong> from the menu.</li>
        <li>Scroll to <strong>Delete account</strong>, enter your password (or account email if you signed up with Google), and confirm.</li>
    </ol>
    <p>Your profile, events, listings, study groups and messages are removed when the account is deleted.</p>

    <h2>In the mobile app</h2>
    <p>The app doesn't have in-app account deletion yet, so use the request form below. We'll email you a secure link — click it within 24 hours and your account is deleted immediately.</p>

    <h2>Request deletion by email</h2>
    @if (session('status'))
        <p class="text-green-700 font-semibold">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="text-red-600 font-semibold">{{ $errors->first() }}</p>
    @endif
    <form method="POST" action="{{ route('account.delete.request') }}" class="space-y-3">
        @csrf
        <div>
            <label for="email" class="block text-sm font-bold mb-1">Account email address</label>
            <input id="email" name="email" type="email" required value="{{ old('email') }}"
                   class="w-full rounded-xl border-uni-line px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-uni-gold">
        </div>
        <button type="submit" class="bg-uni-gold text-uni-tealdeep font-extrabold text-sm px-6 py-2.5 rounded-full hover:opacity-90 transition">
            Email me a deletion link
        </button>
    </form>
    <p class="text-xs text-uni-ink/50 mt-2">Prefer email? Write to <a href="mailto:collinskibowen@gmail.com">collinskibowen@gmail.com</a> from your account email and we'll delete it for you.</p>
</x-legal>
