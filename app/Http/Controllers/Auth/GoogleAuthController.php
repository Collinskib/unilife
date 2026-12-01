<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    // GET /auth/google — send the user to Google (same shape as nipange's ?start=1)
    public function redirect(Request $request)
    {
        $next = $request->query('next', '/events');
        if (! Str::startsWith($next, '/') || Str::startsWith($next, '//')) {
            $next = '/events';
        }
        if ($request->user()) {
            return redirect($next);
        }
        $request->session()->put('oauth_next', $next);
        // mobile=1 → after sign-in, deep-link back into the app with a token
        if ($request->boolean('mobile')) {
            $request->session()->put('oauth_mobile', true);
        }

        return Socialite::driver('google')
            ->redirectUrl(route('auth.google.callback', absolute: true))
            ->redirect();
    }

    // GET /auth/google/callback — exchange code, find-or-create user, log in
    public function callback(Request $request)
    {
        $next = $request->session()->pull('oauth_next', '/events');
        $mobile = $request->session()->pull('oauth_mobile', false);

        // Mobile browsers replay the callback URL after a successful sign-in
        // (tab restore, back button, retry) — state is already consumed but the
        // user is signed in. Treat that as success, not an error.
        if ($request->user()) {
            return redirect($next);
        }
        if ($request->query('error')) {
            return redirect()->route('login')->with('status', 'Google sign-in was cancelled.');
        }

        try {
            $g = Socialite::driver('google')
                ->redirectUrl(route('auth.google.callback', absolute: true))
                ->user();
        } catch (\Throwable) {
            return redirect()->route('login')->with('status', 'Google sign-in failed — please try again.');
        }

        $email = Str::lower(trim((string) $g->getEmail()));
        if ($email === '') {
            return redirect()->route('login')->with('status', 'Google did not share an email address.');
        }

        $user = User::where('email', $email)->first();
        $newUser = false;
        if (! $user) {
            $user = User::create([
                'name' => Str::limit(trim((string) $g->getName()) ?: Str::before($email, '@'), 60, ''),
                'username' => $this->uniqueUsername($email, $g->getName()),
                'email' => $email,
                'password' => bcrypt(Str::random(32)),
                'email_verified_at' => now(),
                'avatar' => $this->fetchAvatar($g->getAvatar()),
            ]);
            $newUser = true;
        } elseif (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        // mobile flow: hand the app a Sanctum token via the unilife:// deep link
        if ($mobile) {
            $token = $user->createToken('app')->plainTextToken;
            $needsProfile = $newUser || ! $user->university_id;
            return redirect('unilife://auth?token=' . urlencode($token) . ($needsProfile ? '&new=1' : ''));
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        // Google sign-ups skip registration, so they land on profile edit to
        // pick their university/course — like nipange's complete-profile bounce.
        return redirect($newUser ? route('profile.edit', ['welcome' => 1]) : $next)
            ->with('status', $newUser ? 'Karibu! Finish setting up your profile.' : "Karibu back, {$user->name}!");
    }

    private function uniqueUsername(string $email, ?string $name): string
    {
        $base = Str::slug(Str::before($email, '@'));
        if ($base === '') {
            $base = Str::slug((string) $name) ?: 'student';
        }
        $base = Str::limit($base, 20, '');
        $candidate = $base;
        while (User::where('username', $candidate)->exists()) {
            $candidate = $base . Str::lower(Str::random(4));
        }
        return $candidate;
    }

    // Download the Google avatar into public storage, like nipange's oauth_avatar()
    private function fetchAvatar(?string $url): ?string
    {
        if (! $url || ! Str::startsWith($url, 'https://')) {
            return null;
        }
        try {
            $raw = Http::timeout(10)->get($url)->body();
        } catch (\Throwable) {
            return null;
        }
        $ext = match (true) {
            str_starts_with($raw, "\xFF\xD8") => 'jpg',
            str_starts_with($raw, "\x89PNG") => 'png',
            str_starts_with($raw, 'RIFF') => 'webp',
            default => null,
        };
        if (! $ext) {
            return null;
        }
        $path = 'avatars/' . bin2hex(random_bytes(10)) . '.' . $ext;
        Storage::disk('public')->put($path, $raw);
        return $path;
    }
}
