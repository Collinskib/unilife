<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SeoVisit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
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
        $mobile = $request->boolean('mobile');
        $return = '';
        if ($mobile) {
            $candidate = (string) $request->query('return', '');
            if (in_array(Str::before($candidate, ':'), ['unilife', 'exp', 'exps'], true)) {
                $return = $candidate;
            }
        }
        if ($request->user()) {
            if ($mobile && $return !== '') {
                return $this->redirectToMobile($request->user(), $return);
            }

            return redirect($next);
        }
        $request->session()->put('oauth_next', $next);
        // mobile=1 → after sign-in, deep-link back into the app with a token.
        // The app sends its own return URL: exp://… inside Expo Go (which can't
        // own the unilife:// scheme) and unilife:// in a real build.
        if ($mobile) {
            $request->session()->put('oauth_mobile', true);
            if ($return !== '') {
                $request->session()->put('oauth_return', $return);
            }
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
        $return = $request->session()->pull('oauth_return', 'unilife://auth');

        // Mobile browsers replay the callback URL after a successful sign-in
        // (tab restore, back button, retry) — state is already consumed but the
        // user is signed in. Treat that as success, not an error.
        if ($mobile && $request->user()) {
            return $this->redirectToMobile($request->user(), $return);
        }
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

        $user = User::where('google_id', $g->getId())->first()
            ?? User::where('email', $email)->first();
        $newUser = false;
        if (! $user) {
            $user = User::create([
                'name' => Str::limit(trim((string) $g->getName()) ?: Str::before($email, '@'), 60, ''),
                'username' => $this->uniqueUsername($email, $g->getName()),
                'email' => $email,
                'google_id' => $g->getId(),
                'password' => null,
                'email_verified_at' => now(),
                'avatar' => $this->fetchAvatar($g->getAvatar()),
            ]);
            $newUser = true;
        } else {
            // Link the Google account if we matched on email, and treat Google
            // sign-in as email verification.
            $dirty = [];
            if (! $user->google_id) {
                $dirty['google_id'] = $g->getId();
            }
            if (! $user->email_verified_at) {
                $dirty['email_verified_at'] = now();
            }
            if ($dirty) {
                $user->forceFill($dirty)->save();
            }
        }

        // mobile flow: hand the app a Sanctum token via its deep link
        if ($mobile) {
            return $this->redirectToMobile($user, $return, $newUser);
        }

        $seoVisitId = $request->session()->pull('seo_visit_id');
        Auth::login($user, remember: true);
        $request->session()->regenerate();
        if ($newUser) {
            SeoVisit::markConverted($seoVisitId, $user);
            $request->session()->flash('seo_signup', true);
            $request->session()->flash('seo_signup_method', 'google');
        }

        // Google sign-ups skip registration — send them through the same
        // details wizard (onboarding) before landing. Keep the originally
        // requested page in the session so onboarding can honour it.
        $needsOnboarding = $newUser || ! $user->university_id || ! $user->county_id || ! $user->course;
        if ($needsOnboarding) {
            $request->session()->put('oauth_next', $next);
        }

        return redirect($needsOnboarding ? route('onboarding') : $next)
            ->with('status', $newUser ? 'Karibu! Finish setting up your profile.' : "Karibu back, {$user->name}!");
    }

    private function redirectToMobile(User $user, string $return, bool $newUser = false): RedirectResponse
    {
        $token = $user->createToken('app')->plainTextToken;
        $needsProfile = $newUser || ! $user->university_id;
        $sep = str_contains($return, '?') ? '&' : '?';

        return redirect($return.$sep.'token='.urlencode($token).($needsProfile ? '&new=1' : ''));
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
            $candidate = $base.Str::lower(Str::random(4));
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
        $path = 'avatars/'.bin2hex(random_bytes(10)).'.'.$ext;
        Storage::disk('public')->put($path, $raw);

        return $path;
    }
}
