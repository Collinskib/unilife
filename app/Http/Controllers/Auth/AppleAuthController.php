<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AppleAuthController extends Controller
{
    private const APPLE_AUTH = 'https://appleid.apple.com/auth';

    private const APPLE_ISSUER = 'https://appleid.apple.com';

    // GET /auth/apple — send the user to Apple.
    public function redirect(Request $request)
    {
        $next = $request->query('next', '/events');
        if (! Str::startsWith($next, '/') || Str::startsWith($next, '//')) {
            $next = '/events';
        }
        if ($request->user()) {
            return redirect($next);
        }

        // Apple form-posts the callback cross-site, so the session cookie
        // (SameSite=Lax) never arrives — keep the flow state in the cache,
        // keyed by the opaque `state` value we hand to Apple.
        $state = Str::random(40);
        $return = '';
        if ($request->boolean('mobile')) {
            $candidate = (string) $request->query('return', '');
            if (in_array(Str::before($candidate, ':'), ['unilife', 'exp', 'exps'], true)) {
                $return = $candidate;
            }
        }

        if (! $this->configured()) {
            // Mobile: bounce straight back to the app instead of stranding the
            // auth sheet on the web login page.
            if ($request->boolean('mobile') && $return !== '') {
                $sep = str_contains($return, '?') ? '&' : '?';
                return redirect($return . $sep . 'error=not_configured');
            }
            return redirect()->route('login')->with('status', 'Apple sign-in is not configured yet.');
        }
        Cache::put("oauth_state:{$state}", [
            'next' => $next,
            'mobile' => $request->boolean('mobile'),
            'return' => $return,
        ], now()->addMinutes(10));

        return redirect(self::APPLE_AUTH . '/authorize?' . http_build_query([
            'client_id' => config('services.apple.client_id'),
            'redirect_uri' => route('auth.apple.callback', absolute: true),
            'response_type' => 'code',
            'scope' => 'name email',
            'response_mode' => 'form_post',
            'state' => $state,
        ]));
    }

    // POST /auth/apple/callback — Apple form-posts the code here.
    public function callback(Request $request)
    {
        $flow = Cache::pull('oauth_state:' . (string) $request->input('state'));
        $next = $flow['next'] ?? '/events';
        $mobile = $flow['mobile'] ?? false;
        $return = $flow['return'] ?? 'unilife://auth';

        if ($request->user()) {
            return redirect($next);
        }
        $fail = fn (string $message) => redirect()->route('login')->with('status', $message);

        if (! is_array($flow)) {
            return $fail('Apple sign-in failed — please try again.');
        }
        if ($request->input('error')) {
            return $fail('Apple sign-in was cancelled.');
        }

        try {
            $identity = $this->exchange($request);
        } catch (\Throwable $e) {
            report($e);
            return $fail('Apple sign-in failed — please try again.');
        }

        $appleId = (string) ($identity['sub'] ?? '');
        $email = Str::lower(trim((string) ($identity['email'] ?? '')));
        if ($appleId === '' || $email === '') {
            return $fail('Apple did not share an email address.');
        }

        $user = User::where('apple_id', $appleId)->first()
            ?? User::where('email', $email)->first();
        $newUser = false;
        if (! $user) {
            $user = User::create([
                'name' => Str::limit(trim((string) ($identity['name'] ?? '')) ?: Str::before($email, '@'), 60, ''),
                'username' => $this->uniqueUsername($email, $identity['name'] ?? null),
                'email' => $email,
                'apple_id' => $appleId,
                'password' => null,
                'email_verified_at' => now(),
            ]);
            $newUser = true;
        } else {
            $dirty = [];
            if (! $user->apple_id) {
                $dirty['apple_id'] = $appleId;
            }
            if (! $user->email_verified_at) {
                $dirty['email_verified_at'] = now();
            }
            if ($dirty) {
                $user->forceFill($dirty)->save();
            }
        }

        if ($mobile) {
            $token = $user->createToken('app')->plainTextToken;
            $needsProfile = $newUser || ! $user->university_id;
            $sep = str_contains($return, '?') ? '&' : '?';
            return redirect($return . $sep . 'token=' . urlencode($token) . ($needsProfile ? '&new=1' : ''));
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        $needsOnboarding = $newUser || ! $user->university_id || ! $user->county_id || ! $user->course;
        if ($needsOnboarding) {
            $request->session()->put('oauth_next', $next);
        }

        return redirect($needsOnboarding ? route('onboarding') : $next)
            ->with('status', $newUser ? 'Karibu! Finish setting up your profile.' : "Karibu back, {$user->name}!");
    }

    /**
     * Swap the authorization code for tokens, verify Apple's id_token against
     * Apple's JWKS, and return sub/email/name. Apple's `user` JSON (name) is
     * only sent on the very first authorization.
     *
     * @return array{sub: string, email: string, name: ?string}
     */
    private function exchange(Request $request): array
    {
        $code = (string) $request->input('code');
        if ($code === '') {
            throw new \RuntimeException('Missing Apple authorization code.');
        }

        $token = Http::asForm()->post(self::APPLE_AUTH . '/token', [
            'client_id' => config('services.apple.client_id'),
            'client_secret' => $this->clientSecret(),
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => route('auth.apple.callback', absolute: true),
        ]);
        $token->throw();
        $idToken = (string) $token->json('id_token');
        if ($idToken === '') {
            throw new \RuntimeException('Apple token response had no id_token.');
        }

        $jwks = Cache::remember('apple_jwks', now()->addDay(), fn () =>
            Http::get(self::APPLE_AUTH . '/keys')->throw()->json());
        $payload = JWT::decode($idToken, JWK::parseKeySet($jwks, 'ES256'));

        if (($payload->iss ?? null) !== self::APPLE_ISSUER
            || ! in_array(config('services.apple.client_id'), (array) ($payload->aud ?? []), true)) {
            throw new \RuntimeException('Apple id_token issuer/audience mismatch.');
        }

        $name = null;
        $rawUser = json_decode((string) $request->input('user', ''), true);
        $fullName = trim(implode(' ', array_filter([
            $rawUser['name']['firstName'] ?? null,
            $rawUser['name']['lastName'] ?? null,
        ])));
        if ($fullName !== '') {
            $name = $fullName;
        }

        return [
            'sub' => (string) ($payload->sub ?? ''),
            'email' => (string) ($payload->email ?? ''),
            'name' => $name,
        ];
    }

    // ES256 client secret JWT Apple requires for the token exchange.
    private function clientSecret(): string
    {
        $now = time();
        return JWT::encode([
            'iss' => config('services.apple.team_id'),
            'iat' => $now,
            'exp' => $now + 1800,
            'aud' => self::APPLE_ISSUER,
            'sub' => config('services.apple.client_id'),
        ], $this->privateKey(), 'ES256', config('services.apple.key_id'));
    }

    private function privateKey(): string
    {
        // .env values can't hold real newlines — accept the escaped form.
        return str_replace('\\n', "\n", (string) config('services.apple.private_key'));
    }

    private function configured(): bool
    {
        return (bool) (config('services.apple.client_id')
            && config('services.apple.team_id')
            && config('services.apple.key_id')
            && config('services.apple.private_key'));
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
}
