<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\County;
use App\Models\Event;
use App\Models\EventMessage;
use App\Models\Listing;
use App\Models\ListingReview;
use App\Models\Message;
use App\Models\Post;
use App\Models\PostComment;
use App\Models\Report;
use App\Models\Story;
use App\Models\StoryView;
use App\Models\StudyAnswer;
use App\Models\StudyGroup;
use App\Models\StudyQuestion;
use App\Models\University;
use App\Models\User;
use App\Models\Venue;
use App\Notifications\UniLifeNotification;
use App\Notifications\VerifyAppEmail;
use App\Support\CoverVideos;
use App\Support\GalleryImages;
use App\Support\ImageUploads;
use Carbon\Carbon;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ApiController extends Controller
{
    // ---------- auth ----------

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(8)],
            'university_id' => 'nullable|exists:universities,id',
            'campus_id' => 'nullable|exists:campuses,id',
            'county_id' => 'nullable|exists:counties,id',
            'course' => 'nullable|string|max:120',
            'year_of_study' => 'nullable|integer|min:1|max:7',
        ]);
        $data['password'] = Hash::make($data['password']);
        $data['username'] = $this->uniqueUsername($data['email'], $data['name']);
        $user = User::create($data);
        try {
            $user->notify(new VerifyAppEmail);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['token' => $user->createToken('app')->plainTextToken, 'user' => $this->userJson($user)], 201);
    }

    public function login(Request $request)
    {
        $request->validate(['email' => 'required|email', 'password' => 'required']);
        $user = User::where('email', Str::lower($request->email))->first();
        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages(['email' => ['Wrong email or password.']]);
        }

        return response()->json(['token' => $user->createToken('app')->plainTextToken, 'user' => $this->userJson($user)]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['ok' => true]);
    }

    // Expo push token registration — the app posts its device token after
    // login so UniLifeNotification can reach it via the push channel.
    public function registerDevice(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255', 'regex:/^(ExponentPushToken|ExpoPushToken)\[.+\]$/'],
            'platform' => ['nullable', 'string', 'max:20'],
        ]);
        $request->user()->pushTokens()->updateOrCreate(
            ['token' => $data['token']],
            ['platform' => $data['platform'] ?? null]
        );

        return response()->json(['ok' => true]);
    }

    public function removeDevice(Request $request)
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:255']]);
        $request->user()->pushTokens()->where('token', $data['token'])->delete();

        return response()->json(['ok' => true]);
    }

    public function me(Request $request)
    {
        return response()->json($this->userJson($request->user()));
    }

    public function updateMe(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'sometimes|string|max:120',
            'username' => 'sometimes|nullable|string|max:40|unique:users,username,'.$user->id,
            'phone' => 'nullable|string|max:30',
            'university_id' => 'nullable|exists:universities,id',
            'campus_id' => 'nullable|exists:campuses,id',
            'county_id' => 'nullable|exists:counties,id',
            'course' => 'nullable|string|max:120',
            'year_of_study' => 'nullable|integer|min:1|max:7',
            'gender' => 'nullable|string|max:20',
            'bio' => 'nullable|string|max:1000',
            'fun_fact' => 'nullable|string|max:200',
            'interests' => 'nullable|string|max:300',
            'profile_visibility' => 'nullable|in:public,students,private',
            'story_privacy' => 'nullable|in:everyone,followers',
        ]);
        $user->update($data);

        // Profile photos arrive either as multipart files or base64 (data-url safe),
        // mirroring nipange's photo_b64 flow — the app crops/edits client-side.
        foreach (['avatar' => 'avatars', 'cover_photo' => 'covers'] as $field => $dir) {
            $stored = null;
            if ($request->hasFile($field)) {
                $stored = ImageUploads::normalize($request->file($field))->store($dir, 'public');
            } elseif ($request->filled("{$field}_b64")) {
                $stored = $this->storeBase64Image((string) $request->input("{$field}_b64"), $dir);
                if ($stored === false) {
                    return response()->json(['error' => 'That image could not be used — try a JPG, PNG or WebP under 4 MB.'], 422);
                }
            }
            if ($stored) {
                $user->{$field} = $stored;
            }
        }
        if ($request->hasFile('avatar') || $request->filled('avatar_b64') || $request->hasFile('cover_photo') || $request->filled('cover_photo_b64')) {
            $user->save();
        }

        return response()->json($this->userJson($user->fresh()));
    }

    // Decode a base64/data-url image and store it on the public disk.
    // Returns the storage path, null when input is empty, false when invalid.
    private function storeBase64Image(string $b64, string $dir): string|false|null
    {
        if (str_contains($b64, ',')) {
            $b64 = substr($b64, strrpos($b64, ',') + 1);
        }
        $bin = base64_decode($b64, true);
        if ($bin === false || strlen($bin) > 4 * 1024 * 1024) {
            return false;
        }
        $info = @getimagesizefromstring($bin);
        $ext = match ($info['mime'] ?? '') {
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', default => null,
        };
        if (! $ext) {
            return false;
        }
        $name = $dir.'/'.Str::lower(Str::random(20)).'.'.$ext;

        return Storage::disk('public')->put($name, $bin) ? $name : false;
    }

    // ---------- email verification (mobile) ----------

    public function resendVerification(Request $request)
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return response()->json(['ok' => true, 'already' => true]);
        }
        try {
            $user->notify(new VerifyAppEmail);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['ok' => true]);
    }

    // public signed link from the verification email — no login needed.
    // Verifies the user then shows a page that deep-links back into the app.
    public function verifyEmail(Request $request, User $user, string $hash)
    {
        // Manual signature check (instead of the `signed` middleware) so an
        // expired or broken link gets a friendly page — not a JSON 403.
        if (! $request->hasValidSignature()) {
            $expired = (int) $request->query('expires', 0) !== 0
                && now()->getTimestamp() > (int) $request->query('expires');

            return response()->make($this->verifyResultPage(
                $expired ? '⏳' : '🔗',
                $expired ? 'This link has expired' : 'This link didn&rsquo;t work',
                $expired
                    ? 'Verification links expire after 24 hours. Open the UniLife app and tap <b>Resend verification email</b> on the gold banner — then use the new link straight away.'
                    : 'The link may have been broken when copied out of the email. Open the verification email on this device and tap the link directly — or resend it from the UniLife app.'
            ), 403);
        }

        abort_unless(hash_equals($hash, sha1($user->getEmailForVerification())), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return response()->make($this->verifyResultPage(
            '🎓✅',
            'Email verified!',
            'Your UniLife account is confirmed. You can go back to the app now.',
            true
        ));
    }

    private function verifyResultPage(string $emoji, string $title, string $message, bool $autoOpen = false): string
    {
        $script = $autoOpen ? "<script>setTimeout(function(){location='unilife://verified'},400);</script>" : '';

        return <<<HTML
<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{$title} — UniLife</title>
<style>
  body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0B3D3A;font-family:system-ui,sans-serif}
  .card{background:#F7F4E8;border-radius:20px;padding:36px 28px;text-align:center;max-width:340px;margin:20px}
  h1{color:#1A2E2C;font-size:22px;margin:12px 0 6px} p{color:rgba(26,46,44,.65);font-size:14px;line-height:1.5;margin:0 0 20px}
  a{display:inline-block;background:#F5B800;color:#08302E;text-decoration:none;font-weight:800;font-size:15px;padding:13px 28px;border-radius:999px}
  .big{font-size:44px;margin:0}
</style></head><body>
<div class="card"><div class="big">{$emoji}</div><h1>{$title}</h1>
<p>{$message}</p>
<a id="open" href="unilife://verified">Open UniLife</a></div>
{$script}
</body></html>
HTML;
    }

    // ---------- meta ----------

    public function meta()
    {
        return response()->json([
            'universities' => University::with('campuses:id,university_id,name')->orderBy('name')->get(['id', 'name', 'short_name']),
            'counties' => County::orderBy('name')->get(['id', 'name']),
            'categories' => Event::CATEGORIES ?? [],
            'listing_categories' => Listing::CATEGORIES ?? [],
            // Marketplace tabs (Marketplace / Services / Housing) — mobile
            // renders these as the top-level sections, mirroring /sell.
            'listing_types' => Listing::TYPES,
            'listing_categories_by_type' => [
                'product' => Listing::CATEGORIES,
                'service' => Listing::SERVICE_CATEGORIES,
                'housing' => Listing::HOUSING_CATEGORIES,
            ],
            'listing_price_units' => Listing::PRICE_UNITS,
            'listing_price_units_by_type' => [
                'product' => [],
                'service' => Listing::SERVICE_PRICE_UNITS,
                'housing' => Listing::HOUSING_PRICE_UNITS,
            ],
        ]);
    }

    // ---------- events ----------

    public function events(Request $request)
    {
        $user = $request->user();
        $query = Event::with(['organizer', 'university'])->withCount('attendees')
            ->where('status', 'active')->where('starts_at', '>=', now()->subDay())
            ->where(function ($q) use ($user) {
                $q->where('visibility', 'public')
                    ->orWhere('user_id', $user->id)
                    ->orWhereExists(function ($sub) use ($user) {
                        $sub->select(\DB::raw(1))->from('event_user')
                            ->whereColumn('event_user.event_id', 'events.id')
                            ->where('event_user.user_id', $user->id);
                    })
                    ->orWhereExists(function ($sub) use ($user) {
                        $sub->select(\DB::raw(1))->from('event_invites')
                            ->whereColumn('event_invites.event_id', 'events.id')
                            ->where('event_invites.user_id', $user->id);
                    });
            });
        if ($request->query('scope', 'campus') === 'campus' && $user->university_id) {
            $query->where(fn ($q) => $q->where('university_id', $user->university_id)->orWhere('eligibility', 'all'));
        }
        if ($c = $request->query('category')) {
            $query->where('category', $c);
        }
        if ($s = $request->query('q')) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$s}%")->orWhere('venue', 'like', "%{$s}%"));
        }
        if ($u = $request->query('university_id')) {
            $query->where(fn ($q) => $q->where('university_id', $u)->orWhere('eligibility', 'all'));
        }
        if ($v = $request->query('venue_id')) {
            $query->where('venue_id', $v);
        }
        if ($request->boolean('picks')) {
            $query->where('is_editors_pick', true);
        }

        return response()->json($query->orderByDesc('attendees_count')->orderBy('starts_at')->limit(30)->get()
            ->map(fn ($e) => $this->eventJson($e, $user)));
    }

    public function eventInvites(Request $request, Event $event)
    {
        $user = $request->user();
        abort_unless($event->user_id === $user->id || $user->role === 'admin', 403);

        return response()->json($event->invitees()->orderBy('name')->get()
            ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'username' => $u->username, 'avatar' => $this->mediaUrl($u->avatar)]));
    }

    public function eventInvite(Request $request, Event $event)
    {
        $user = $request->user();
        abort_unless($event->user_id === $user->id || $user->role === 'admin', 403);
        $data = $request->validate(['user_id' => 'required|exists:users,id']);
        $invitee = \App\Models\User::findOrFail($data['user_id']);
        abort_if($invitee->id === $event->user_id, 422, 'You organize this event.');

        DB::table('event_invites')->updateOrInsert(
            ['event_id' => $event->id, 'user_id' => $invitee->id],
            ['invited_by' => $user->id, 'created_at' => now(), 'updated_at' => now()]
        );
        $invitee->notify(new \App\Notifications\UniLifeNotification(
            'You\'re invited', "{$user->name} invited you to {$event->title}.",
            route('events.show', $event), 'calendar'
        ));

        return response()->json(['ok' => true, 'invitee' => ['id' => $invitee->id, 'name' => $invitee->name, 'username' => $invitee->username, 'avatar' => $this->mediaUrl($invitee->avatar)]], 201);
    }

    public function eventRevokeInvite(Request $request, Event $event, int $userId)
    {
        $user = $request->user();
        abort_unless($event->user_id === $user->id || $user->role === 'admin', 403);

        DB::table('event_invites')->where(['event_id' => $event->id, 'user_id' => $userId])->delete();
        // Revoking cuts access completely — participation rows go too.
        DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $userId])->delete();

        return response()->json(['ok' => true]);
    }

    public function eventJoinRequest(Request $request, Event $event)
    {
        $user = $request->user();
        abort_unless(($event->visibility ?? 'public') === 'invite', 422, 'This event is public.');
        abort_if($event->canAccess($user), 422, 'You already have access.');

        $existing = \App\Models\EventJoinRequest::where(['event_id' => $event->id, 'user_id' => $user->id])->first();
        if (!$existing || $existing->status !== 'pending') {
            \App\Models\EventJoinRequest::updateOrCreate(
                ['event_id' => $event->id, 'user_id' => $user->id],
                ['status' => 'pending']
            );
            $event->organizer->notify(new UniLifeNotification(
                'Join request', "{$user->name} asked to join {$event->title}.",
                route('events.show', $event).'#invitesec', 'users'
            ));
        }

        return response()->json(['ok' => true, 'join_request' => 'pending'], 201);
    }

    public function eventApproveJoinRequest(Request $request, Event $event, int $userId)
    {
        $me = $request->user();
        abort_unless($event->user_id === $me->id || $me->role === 'admin', 403);
        $invitee = \App\Models\User::findOrFail($userId);

        \App\Models\EventJoinRequest::where(['event_id' => $event->id, 'user_id' => $userId])->delete();
        DB::table('event_invites')->updateOrInsert(
            ['event_id' => $event->id, 'user_id' => $userId],
            ['invited_by' => $me->id, 'created_at' => now(), 'updated_at' => now()]
        );
        $invitee->notify(new UniLifeNotification(
            'Request approved', "{$me->name} approved your request to join {$event->title}.",
            route('events.show', $event), 'calendar'
        ));

        return response()->json(['ok' => true, 'invitee' => ['id' => $invitee->id, 'name' => $invitee->name, 'avatar' => $this->mediaUrl($invitee->avatar)]]);
    }

    public function eventDeclineJoinRequest(Request $request, Event $event, int $userId)
    {
        $me = $request->user();
        abort_unless($event->user_id === $me->id || $me->role === 'admin', 403);

        \App\Models\EventJoinRequest::where(['event_id' => $event->id, 'user_id' => $userId])
            ->update(['status' => 'declined']);
        \App\Models\User::find($userId)?->notify(new UniLifeNotification(
            'Request declined', "Your request to join {$event->title} was declined.",
            null, 'calendar'
        ));

        return response()->json(['ok' => true]);
    }

    public function eventShow(Request $request, Event $event)
    {
        // Invite-only events are viewable via the direct link; RSVP/chat access
        // still requires an invite. Non-invited viewers can request to join.
        return response()->json($this->eventJson($event->load(['organizer', 'university'])->loadCount('attendees'), $request->user(), true));
    }

    // toggle a going/interested row, mirroring the web RSVP semantics
    public function rsvp(Request $request, Event $event)
    {
        $request->validate(['type' => 'required|in:going,interested']);
        $user = $request->user();
        abort_unless($event->canAccess($user), 404);
        $type = $request->input('type');

        $exists = DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id, 'type' => $type])->exists();
        if ($exists) {
            DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id, 'type' => $type])->delete();
        } else {
            abort_if($type === 'going' && $event->isFull(), 422, 'This event is full.');
            DB::table('event_user')->updateOrInsert(
                ['event_id' => $event->id, 'user_id' => $user->id, 'type' => $type],
                ['created_at' => now(), 'updated_at' => now()]
            );
            if ($type === 'going' && $event->user_id !== $user->id) {
                $event->organizer->notify(new UniLifeNotification(
                    'Someone\'s going', "{$user->name} is going to {$event->title}.",
                    route('events.attendees', $event), 'users'
                ));
            }
        }

        return response()->json(['status' => $event->fresh()->userStatus($user), 'attendees' => $event->attendees()->count()]);
    }

    public function saveEvent(Request $request, Event $event)
    {
        $user = $request->user();
        $exists = DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'saved'])->exists();
        $exists
            ? DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'saved'])->delete()
            : DB::table('event_user')->insert(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'saved', 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['status' => $event->fresh()->userStatus($user), 'saved' => ! $exists]);
    }

    public function togglePlay(Request $request, Event $event)
    {
        $user = $request->user();
        $exists = DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'play'])->exists();
        $exists
            ? DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'play'])->delete()
            : DB::table('event_user')->insert(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'play', 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['in_play' => ! $exists]);
    }

    public function picks(Request $request)
    {
        $user = $request->user();

        return response()->json(
            Event::with(['organizer', 'university'])->withCount('attendees')
                ->where('status', 'active')->where('is_editors_pick', true)
                ->where('starts_at', '>=', now()->subDay())
                ->orderBy('starts_at')->limit(12)->get()
                ->map(fn ($e) => $this->eventJson($e, $user))
        );
    }

    public function weekend(Request $request)
    {
        $user = $request->user();
        [$start, $end] = Event::weekendRange();

        $events = Event::with(['organizer', 'university'])->withCount('attendees')
            ->where('status', 'active')->whereBetween('starts_at', [$start, $end])
            ->orderBy('starts_at')->limit(30)->get();

        return response()->json([
            'start' => $start->toIso8601String(),
            'end' => $end->toIso8601String(),
            'events' => $events->map(fn ($e) => $this->eventJson($e, $user)),
        ]);
    }

    public function play(Request $request)
    {
        $user = $request->user();

        return response()->json(
            $user->playEvents()->with(['organizer', 'university'])->withCount('attendees')
                ->where('starts_at', '>=', now()->subDay())
                ->orderBy('starts_at')->get()
                ->map(fn ($e) => $this->eventJson($e, $user))
        );
    }

    public function venues()
    {
        return response()->json(
            Venue::active()->with('university')->withCount('upcomingEvents')
                ->orderByDesc('is_featured')->orderByDesc('upcoming_events_count')->orderBy('name')
                ->get()->map(fn ($v) => $this->venueJson($v))
        );
    }

    public function venueShow(Venue $venue)
    {
        abort_unless($venue->is_active, 404);
        $user = request()->user();

        return response()->json([
            'venue' => $this->venueJson($venue->load('university')),
            'events' => $venue->upcomingEvents()
                ->with(['organizer', 'university'])->withCount('attendees')
                ->limit(30)->get()
                ->map(fn ($e) => $this->eventJson($e, $user)),
        ]);
    }

    // ---------- people ----------

    public function people(Request $request)
    {
        $user = $request->user();
        $blockedIds = DB::table('blocks')->where('blocker_id', $user->id)->pluck('blocked_id')
            ->merge(DB::table('blocks')->where('blocked_id', $user->id)->pluck('blocker_id'));

        $query = User::with(['university', 'county'])->withCount('followers')
            ->where('users.id', '!=', $user->id)->whereNotIn('users.id', $blockedIds)
            ->where('profile_visibility', '!=', 'private');
        // Discovery spans all universities — people at the user's own university
        // sort first when they have one. Filter explicitly via university_id.
        if ($s = $request->query('q')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('username', 'like', "%{$s}%"));
        }
        if ($u = $request->query('university_id')) {
            $query->where('university_id', $u);
        }
        if ($c = $request->query('course')) {
            $query->where('course', 'like', "%{$c}%");
        }
        if ($y = $request->query('year')) {
            $query->where('year_of_study', $y);
        }

        $followingIds = $user->following()->pluck('followed_id')->flip();

        // ?suggest=1 — "People you may know": same campus or shared events.
        if ($request->boolean('suggest')) {
            $sharedCounts = DB::table('event_user')
                ->whereIn('type', ['going', 'interested', 'play'])
                ->whereIn('event_id', DB::table('event_user')
                    ->where('user_id', $user->id)->whereIn('type', ['going', 'interested', 'play'])
                    ->select('event_id'))
                ->where('user_id', '!=', $user->id)
                ->select('user_id', DB::raw('COUNT(DISTINCT event_id) as shared'))
                ->groupBy('user_id')->pluck('shared', 'user_id');

            $candidates = User::with('university')->withCount('followers')
                ->where('users.id', '!=', $user->id)->whereNotIn('users.id', $blockedIds)
                ->whereNotIn('users.id', $user->following()->pluck('followed_id'))
                ->where('profile_visibility', '!=', 'private')
                ->where(function ($q) use ($user, $sharedCounts) {
                    $q->when($user->university_id, fn ($x) => $x->where('university_id', $user->university_id))
                        ->orWhereIn('users.id', $sharedCounts->keys()->all());
                })
                ->limit(40)->get();

            $suggestions = $candidates
                ->sortByDesc(fn ($u) => ($sharedCounts[$u->id] ?? 0) * 100
                    + ($u->university_id === $user->university_id ? 10 : 0)
                    + min($u->followers_count ?? 0, 50) / 50)
                ->take(8)->values();

            if ($suggestions->isEmpty()) {
                $suggestions = User::with('university')->withCount('followers')
                    ->where('users.id', '!=', $user->id)->whereNotIn('users.id', $blockedIds)
                    ->whereNotIn('users.id', $user->following()->pluck('followed_id'))
                    ->where('profile_visibility', '!=', 'private')
                    ->orderByDesc('followers_count')->limit(8)->get();
                $sharedCounts = collect();
            }

            return response()->json($suggestions->map(fn ($p) => $this->personJson($p) + [
                'following' => false,
                'shared_events' => $sharedCounts[$p->id] ?? 0,
                'same_campus' => (bool) ($user->university_id && $p->university_id === $user->university_id),
            ])->values());
        }

        // Discovery hides people you already follow (they live under /me/following);
        // pass include_followed=1 for pickers that must reach everyone (e.g. new chat).
        if (! $request->boolean('include_followed')) {
            $query->whereNotIn('users.id', $followingIds->keys());
        }
        if ($user->university_id) {
            $query->orderByRaw('CASE WHEN university_id = ? THEN 0 ELSE 1 END', [$user->university_id]);
        }

        return response()->json($query->orderByDesc('is_verified')->orderBy('name')->limit(60)->get()
            ->map(fn ($p) => $this->personJson($p) + ['following' => isset($followingIds[$p->id])]));
    }

    // People I follow — the app's "friends" section (mirrors PeopleController::index).
    public function following(Request $request)
    {
        $user = $request->user();
        $blockedIds = DB::table('blocks')->where('blocker_id', $user->id)->pluck('blocked_id')
            ->merge(DB::table('blocks')->where('blocked_id', $user->id)->pluck('blocker_id'));

        return response()->json(
            $user->following()->with(['university', 'county'])->withCount('followers')
                ->orderBy('name')->get()
                ->reject(fn ($f) => $f->profile_visibility === 'private' || $blockedIds->contains($f->id))
                ->map(fn ($p) => $this->personJson($p) + ['following' => true])
                ->values()
        );
    }

    public function personShow(Request $request, User $user)
    {
        $me = $request->user();
        $user->load(['university', 'campus', 'county'])->loadCount(['followers', 'following']);

        return response()->json($this->personJson($user) + [
            'following' => $me->isFollowing($user),
            'is_me' => $me->id === $user->id,
            'mutual' => $me->following()->whereIn('followed_id', $user->followers()->pluck('users.id'))->count(),
            'events' => $user->events()->where('status', 'active')->where('starts_at', '>=', now())->orderBy('starts_at')->limit(6)->get()->map(fn ($e) => $this->eventJson($e, $me)),
            'listings' => $user->listings()->where('status', 'active')->latest()->limit(6)->get()->map(fn ($l) => $this->listingJson($l)),
            'posts' => $user->posts()->with(['user', 'comments.user'])->withCount('likes')->latest()->limit(10)->get()
                ->map(fn ($p) => $this->postJson($p, $me)),
            'stories' => $user->stories()->active()->withCount('views')->latest()->get()
                ->load('user')
                ->filter(fn ($s) => $s->canBeViewedBy($me))->values()
                ->map(fn ($s) => $this->storyJson($s)),
        ]);
    }

    // ---------- posts & stories ----------

    public function createPost(Request $request)
    {
        $data = $request->validate([
            'body' => 'required_without:images,video|nullable|string|max:5000',
            'images.*' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,heic,heif|max:20480',
            'video' => 'nullable|file|mimes:mp4,mov,webm,m4v,3gp|max:102400',
        ]);
        $images = [];
        if ($request->hasFile('images')) {
            foreach (array_slice($request->file('images'), 0, 4) as $img) {
                $images[] = ImageUploads::normalize($img)->store('posts', 'public');
            }
        }
        $video = $request->hasFile('video') ? $request->file('video')->store('posts', 'public') : null;
        $post = Post::create([
            'user_id' => $request->user()->id,
            'body' => $data['body'] ?? null,
            'images' => $images ?: null,
            'video' => $video,
        ]);

        return response()->json(['ok' => true, 'post' => $this->postJson($post->load(['user', 'comments.user'])->loadCount('likes'), $request->user())], 201);
    }

    public function likePost(Request $request, Post $post)
    {
        $user = $request->user();
        $liked = $user->likedPosts()->where('posts.id', $post->id)->exists();
        $liked ? $user->likedPosts()->detach($post->id) : $user->likedPosts()->attach($post->id);

        return response()->json(['liked' => ! $liked, 'likes_count' => $post->likes()->count()]);
    }

    public function commentPost(Request $request, Post $post)
    {
        $data = $request->validate(['body' => 'required|string|max:1000']);
        $comment = PostComment::create([
            'post_id' => $post->id, 'user_id' => $request->user()->id, 'body' => $data['body'],
        ])->load('user');

        return response()->json(['ok' => true, 'comment' => [
            'id' => $comment->id, 'body' => $comment->body, 'is_mine' => true,
            'user' => $this->personJson($comment->user), 'time' => $comment->created_at?->diffForHumans(short: true),
        ]], 201);
    }

    public function destroyPostComment(Request $request, Post $post, PostComment $comment)
    {
        abort_unless($comment->post_id === $post->id, 404);
        abort_unless($comment->user_id === $request->user()->id || $request->user()->role === 'admin', 403);
        $comment->delete();

        return response()->json(['ok' => true]);
    }

    public function destroyPost(Request $request, Post $post)
    {
        abort_unless($post->user_id === $request->user()->id || $request->user()->role === 'admin', 403);
        $post->delete();

        return response()->json(['ok' => true]);
    }

    public function createStory(Request $request)
    {
        $data = $request->validate([
            'media' => 'required|file',
            'media_type' => 'required|in:image,video',
        ]);
        $request->validate(['media' => $data['media_type'] === 'video' ? 'file|mimes:mp4,mov,webm,m4v,3gp|max:102400' : 'file|mimes:jpg,jpeg,png,webp,gif,heic,heif|max:20480']);
        $story = Story::create([
            'user_id' => $request->user()->id,
            'media' => $request->file('media')->store('stories', 'public'),
            'media_type' => $data['media_type'],
        ]);

        return response()->json(['ok' => true, 'story' => $this->storyJson($story->load('user'))], 201);
    }

    public function viewStory(Request $request, Story $story)
    {
        $user = $request->user();
        abort_unless($story->created_at >= now()->subHours(Story::TTL_HOURS), 404);
        abort_unless($story->canBeViewedBy($user), 403);

        if ($story->user_id !== $user->id) {
            StoryView::updateOrCreate(
                ['story_id' => $story->id, 'user_id' => $user->id],
                ['viewed_at' => now()]
            );
        }

        return response()->json(['ok' => true, 'views_count' => $story->views()->count()]);
    }

    public function storyViewers(Request $request, Story $story)
    {
        $user = $request->user();
        abort_unless($story->user_id === $user->id || $user->role === 'admin', 403);

        return response()->json([
            'viewers' => $story->viewers()->get()->map(fn ($v) => $this->personJson($v) + [
                'viewed_at' => $v->pivot->viewed_at,
            ])->values(),
        ]);
    }

    public function storiesFeed(Request $request)
    {
        return response()->json(
            Story::feedFor($request->user())->map(fn ($s) => $this->storyJson($s))->values()
        );
    }

    public function destroyStory(Request $request, Story $story)
    {
        abort_unless($story->user_id === $request->user()->id || $request->user()->role === 'admin', 403);
        $story->delete();

        return response()->json(['ok' => true]);
    }

    public function follow(Request $request, User $user)
    {
        $me = $request->user();
        abort_if($user->id === $me->id, 422);
        $following = ! $me->isFollowing($user);
        if ($following) {
            $me->following()->attach($user->id);
            $user->notify(new UniLifeNotification('New follower', "{$me->name} started following you.", route('people.show', $user->username ?: $user->id), 'users'));
        } else {
            $me->following()->detach($user->id);
        }

        return response()->json(['following' => $following]);
    }

    // ---------- marketplace ----------

    public function listings(Request $request)
    {
        $user = $request->user();
        $type = $request->query('type', 'product');
        if (! isset(Listing::TYPES[$type])) {
            $type = 'product';
        }
        $query = Listing::with(['seller', 'university'])->where('status', 'active')->where('type', $type)
            ->withAvg('reviews', 'rating')->withCount('reviews');
        if ($request->query('scope', 'all') === 'campus' && $user->university_id) {
            $query->where('university_id', $user->university_id);
        }
        if ($s = $request->query('q')) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$s}%")->orWhere('description', 'like', "%{$s}%"));
        }
        if ($c = $request->query('category')) {
            $query->where('category', $c);
        }
        if ($u = $request->query('university_id')) {
            $query->where('university_id', $u);
        }
        if ($m = $request->query('max_price')) {
            $query->where('price', '<=', $m);
        }

        $savedIds = $user->savedListings()->pluck('listings.id')->flip();

        return response()->json($query->latest()->limit(30)->get()
            ->map(fn ($l) => $this->listingJson($l) + ['saved' => isset($savedIds[$l->id])]));
    }

    public function listingShow(Request $request, Listing $listing)
    {
        $user = $request->user();
        $listing->load(['seller', 'university'])
            ->loadAvg('reviews', 'rating')->loadCount('reviews');
        $reviews = $listing->reviews()->with('reviewer')->latest()->get();
        $myReview = $reviews->firstWhere('user_id', $user->id);

        return response()->json($this->listingJson($listing) + [
            'saved' => $user->savedListings()->where('listings.id', $listing->id)->exists(),
            'is_mine' => $listing->user_id === $user->id,
            'average_rating' => $reviews->avg('rating'),
            'my_review' => $myReview ? $this->reviewJson($myReview, $user) : null,
            'reviews' => $reviews->map(fn ($r) => $this->reviewJson($r, $user))->values(),
        ]);
    }

    public function storeReview(Request $request, Listing $listing)
    {
        $user = $request->user();
        abort_if($listing->user_id === $user->id, 403, 'You can\'t review your own listing.');

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'body' => 'nullable|string|max:1000',
        ]);

        $review = ListingReview::updateOrCreate(
            ['listing_id' => $listing->id, 'user_id' => $user->id],
            ['rating' => $data['rating'], 'body' => $data['body'] ?? null]
        )->load('reviewer');

        return response()->json(['ok' => true, 'review' => $this->reviewJson($review, $user)], 201);
    }

    public function destroyReview(Listing $listing, ListingReview $review)
    {
        $user = request()->user();
        abort_unless($review->listing_id === $listing->id, 404);
        abort_unless($review->user_id === $user->id || $user->role === 'admin', 403);
        $review->delete();

        return response()->json(['ok' => true]);
    }

    public function replyReview(Request $request, Listing $listing, ListingReview $review)
    {
        $user = $request->user();
        abort_unless($review->listing_id === $listing->id, 404);
        abort_unless($listing->user_id === $user->id || $user->role === 'admin', 403);

        $data = $request->validate(['reply' => 'required|string|max:1000']);
        $review->update(['seller_reply' => $data['reply'], 'seller_reply_at' => now()]);

        return response()->json(['ok' => true, 'review' => $this->reviewJson($review->fresh('reviewer'), $user)]);
    }

    public function saveListing(Request $request, Listing $listing)
    {
        $user = $request->user();
        $exists = $user->savedListings()->where('listings.id', $listing->id)->exists();
        $exists ? $user->savedListings()->detach($listing->id) : $user->savedListings()->attach($listing->id);

        return response()->json(['saved' => ! $exists]);
    }

    public function createListing(Request $request)
    {
        $type = $request->input('type', 'product');
        if (! isset(Listing::TYPES[$type])) {
            $type = 'product';
        }
        $priceUnits = $type === 'service' ? Listing::SERVICE_PRICE_UNITS : ($type === 'housing' ? Listing::HOUSING_PRICE_UNITS : []);
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'description' => 'nullable|string|max:4000',
            'price' => 'required|numeric|min:0',
            'negotiable' => 'nullable|boolean',
            'category' => 'required|string',
            'condition' => $type === 'product' ? 'required|in:new,used' : 'nullable|in:new,used',
            'price_unit' => $type === 'product' ? 'nullable' : 'required|in:'.implode(',', $priceUnits),
            'pickup_location' => 'nullable|string|max:160',
            'university_id' => 'required|exists:universities,id',
            'images' => 'nullable|array|max:5',
            'images.*' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,heic,heif|max:5120',
            'kept_images' => 'nullable|array',
            'kept_images.*' => 'string|max:255',
            'cover_key' => 'nullable|string|max:255',
        ] + CoverVideos::rules());
        unset($data['kept_images'], $data['cover_key'], $data['cover_video'], $data['cover_video_duration'], $data['remove_cover_video']);
        $data['type'] = $type;
        if ($type === 'product') {
            $data['price_unit'] = null;
        }

        $user = $request->user();
        $data['user_id'] = $user->id;
        $data['negotiable'] = $request->boolean('negotiable');
        $data['images'] = GalleryImages::store($request, 'images', 'listings');
        $data['cover_video'] = CoverVideos::store($request, 'listings/covers');

        $listing = Listing::create($data);

        return response()->json(['ok' => true, 'listing' => $this->listingJson($listing->load(['seller', 'university']))], 201);
    }

    public function updateListing(Request $request, Listing $listing)
    {
        $user = $request->user();
        abort_unless($listing->user_id === $user->id || $user->role === 'admin', 403);

        $type = $listing->type ?: 'product';
        $priceUnits = $type === 'service' ? Listing::SERVICE_PRICE_UNITS : ($type === 'housing' ? Listing::HOUSING_PRICE_UNITS : []);
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'description' => 'nullable|string|max:4000',
            'price' => 'required|numeric|min:0',
            'negotiable' => 'nullable|boolean',
            'category' => 'required|string',
            'condition' => $type === 'product' ? 'required|in:new,used' : 'nullable|in:new,used',
            'price_unit' => $type === 'product' ? 'nullable' : 'required|in:'.implode(',', $priceUnits),
            'pickup_location' => 'nullable|string|max:160',
            'university_id' => 'nullable|exists:universities,id',
            'images' => 'nullable|array|max:5',
            'images.*' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,heic,heif|max:5120',
            'kept_images' => 'nullable|array',
            'kept_images.*' => 'string|max:255',
            'cover_key' => 'nullable|string|max:255',
        ] + CoverVideos::rules());
        unset($data['kept_images'], $data['cover_key'], $data['cover_video'], $data['cover_video_duration'], $data['remove_cover_video']);
        if (empty($data['university_id'])) {
            unset($data['university_id']);
        }
        $data['negotiable'] = $request->boolean('negotiable');
        if ($type === 'product') {
            $data['condition'] = $data['condition'] ?? 'used';
            $data['price_unit'] = null;
        }
        if ($request->hasFile('images') || $request->request->has('kept_images') || $request->request->has('cover_key') || $request->boolean('gallery_touched')) {
            $data['images'] = GalleryImages::store($request, 'images', 'listings', $listing->images ?: []);
        }
        $data['cover_video'] = CoverVideos::store($request, 'listings/covers', $listing->cover_video);

        $listing->update($data);

        return response()->json(['ok' => true, 'listing' => $this->listingJson($listing->fresh(['seller', 'university']))]);
    }

    public function destroyListing(Request $request, Listing $listing)
    {
        $user = $request->user();
        abort_unless($listing->user_id === $user->id || $user->role === 'admin', 403);
        $this->deleteListingMedia($listing);
        $listing->delete();

        return response()->json(['ok' => true]);
    }

    public function toggleSold(Listing $listing)
    {
        $user = request()->user();
        abort_unless($listing->user_id === $user->id || $user->role === 'admin', 403);
        $listing->update(['status' => $listing->status === 'sold' ? 'active' : 'sold']);

        return response()->json(['ok' => true, 'is_sold' => $listing->status === 'sold']);
    }

    // ---------- events ----------

    public function createEvent(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'description' => 'nullable|string|max:4000',
            'category' => 'required|string',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'venue' => 'required|string|max:160',
            'venue_id' => 'nullable|exists:venues,id',
            'location' => 'nullable|string|max:160',
            'university_id' => 'required|exists:universities,id',
            'max_participants' => 'nullable|integer|min:1',
            'is_paid' => 'nullable|boolean',
            'price' => 'nullable|numeric|min:0|required_if:is_paid,1',
            'eligibility' => 'required|in:own_university,all',
            'visibility' => 'nullable|in:public,invite',
            'cover_image' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,heic,heif|max:5120',
            'gallery_images' => 'nullable|array|max:5',
            'gallery_images.*' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,heic,heif|max:5120',
            'kept_images' => 'nullable|array',
            'kept_images.*' => 'string|max:255',
            'cover_key' => 'nullable|string|max:255',
        ] + CoverVideos::rules());
        unset($data['kept_images'], $data['cover_key'], $data['cover_video'], $data['cover_video_duration'], $data['remove_cover_video']);

        $user = $request->user();
        $data['user_id'] = $user->id;
        $data['is_paid'] = $request->boolean('is_paid');
        $this->prepareEventGalleryInput($request);
        $gallery = GalleryImages::store($request, 'gallery_images', 'events');
        $data['gallery_images'] = $gallery;
        $data['cover_image'] = $gallery[0] ?? null;
        $data['cover_video'] = CoverVideos::store($request, 'events/covers');

        $event = Event::create($data);
        DB::table('event_user')->insert(['event_id' => $event->id, 'user_id' => $event->user_id, 'type' => 'going', 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['ok' => true, 'event' => $this->eventJson($event->load(['organizer', 'university'])->loadCount('attendees'), $user)], 201);
    }

    public function updateEvent(Request $request, Event $event)
    {
        $user = $request->user();
        abort_unless($event->user_id === $user->id || $user->role === 'admin', 403);

        $data = $request->validate([
            'title' => 'required|string|max:160',
            'description' => 'nullable|string|max:4000',
            'category' => 'required|string',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'venue' => 'required|string|max:160',
            'venue_id' => 'nullable|exists:venues,id',
            'location' => 'nullable|string|max:160',
            'university_id' => 'nullable|exists:universities,id',
            'max_participants' => 'nullable|integer|min:1',
            'is_paid' => 'nullable|boolean',
            'price' => 'nullable|numeric|min:0',
            'eligibility' => 'required|in:own_university,all',
            'visibility' => 'nullable|in:public,invite',
            'cover_image' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,heic,heif|max:5120',
            'gallery_images' => 'nullable|array|max:5',
            'gallery_images.*' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,heic,heif|max:5120',
            'kept_images' => 'nullable|array',
            'kept_images.*' => 'string|max:255',
            'cover_key' => 'nullable|string|max:255',
            'remove_cover' => 'nullable|boolean',
        ] + CoverVideos::rules());
        unset($data['kept_images'], $data['cover_key'], $data['cover_video'], $data['cover_video_duration'], $data['remove_cover_video']);
        if (empty($data['university_id'])) {
            unset($data['university_id']);
        }

        $data['is_paid'] = $request->boolean('is_paid');
        $replaceGallery = $this->prepareEventGalleryInput($request);
        if ($request->boolean('remove_cover') && ! $request->hasFile('gallery_images')) {
            $request->request->add(['kept_images' => []]);
            $replaceGallery = true;
        }
        if ($replaceGallery) {
            $gallery = GalleryImages::store($request, 'gallery_images', 'events', $event->galleryImagePaths());
            $data['gallery_images'] = $gallery;
            $data['cover_image'] = $gallery[0] ?? null;
        } else {
            unset($data['gallery_images'], $data['cover_image']);
        }
        unset($data['remove_cover']);
        $data['cover_video'] = CoverVideos::store($request, 'events/covers', $event->cover_video);

        $event->update($data);

        foreach ($event->attendees()->where('users.id', '!=', $event->user_id)->get() as $attendee) {
            $attendee->notify(new UniLifeNotification(
                'Event updated', "{$event->title} details changed — check the latest info.",
                route('events.show', $event), 'calendar'
            ));
        }

        return response()->json(['ok' => true, 'event' => $this->eventJson($event->fresh(['organizer', 'university'])->loadCount('attendees'), $user, true)]);
    }

    public function destroyEvent(Request $request, Event $event)
    {
        $user = $request->user();
        abort_unless($event->user_id === $user->id || $user->role === 'admin', 403);

        foreach ($event->attendees()->where('users.id', '!=', $event->user_id)->get() as $attendee) {
            $attendee->notify(new UniLifeNotification(
                'Event deleted', "{$event->title} was deleted by the organizer.",
                route('events.index'), 'calendar'
            ));
        }

        $this->deleteEventMedia($event);
        $event->delete();

        return response()->json(['ok' => true]);
    }

    // ---------- chats ----------

    public function conversations(Request $request)
    {
        $user = $request->user();
        $convs = $user->conversations()->with(['participants', 'latestMessage.sender'])->get()
            ->reject(function ($c) use ($user) {
                // "Delete chat" hides the thread until a newer message lands
                $raw = $c->participants->firstWhere('id', $user->id)?->pivot?->chat_deleted_at;
                $del = $raw ? Carbon::parse($raw) : null;
                if (! $del) {
                    return false;
                }
                $latest = $c->latestMessage?->created_at;

                return ! $latest || $latest->lte($del);
            })
            ->sortByDesc(fn ($c) => $c->latestMessage?->created_at ?? $c->created_at)
            ->map(function ($c) use ($user) {
                $other = $c->is_group ? null : $c->otherParticipant($user);

                return [
                    'id' => $c->id,
                    'other' => $other ? $this->personJson($other) : null,
                    'last_message' => $c->latestMessage ? [
                        'body' => $c->latestMessage->body ?: '📎 attachment',
                        'sender_id' => $c->latestMessage->user_id,
                        'sender_name' => $c->latestMessage->sender?->name,
                        'time' => $c->latestMessage->created_at?->diffForHumans(short: true),
                    ] : null,
                    'unread' => $c->unreadCountFor($user),
                    'muted' => $c->mutedFor($user),
                ];
            })->values();

        $going = DB::table('event_user')->where('user_id', $user->id)->where('type', 'going')->pluck('event_id');
        $chatStates = DB::table('event_chat_state')->where('user_id', $user->id)->get()->keyBy('event_id');
        $groups = Event::query()
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhereIn('id', $going))
            ->where('status', 'active')->where('starts_at', '>', now()->subDays(7))
            ->get()
            ->map(function ($e) use ($user, $chatStates) {
                $last = $e->chatMessages()->latest('id')->first();
                $state = $chatStates[$e->id] ?? null;
                // "Delete chat" on a group hides it until a newer message lands
                $hiddenAt = $state?->hidden_at ? Carbon::parse($state->hidden_at) : null;

                return [
                    'id' => $e->id,
                    'name' => $e->title,
                    'is_host' => $e->user_id === $user->id,
                    'starts_at' => $e->starts_at?->format('j M'),
                    'last_message' => $last ? ($last->body ?: '📎 attachment') : null,
                    'unread' => $e->chatMessages()->where('id', '>', $state?->last_read_id ?? 0)->count(),
                    'muted' => (bool) ($state?->muted),
                    '_hidden' => $hiddenAt && (! $last || $last->created_at->lte($hiddenAt)),
                ];
            })
            ->reject(fn ($g) => $g['_hidden'])
            ->map(fn ($g) => collect($g)->except('_hidden')->all())
            ->values();

        return response()->json(['conversations' => $convs, 'groups' => $groups]);
    }

    // start/open a DM with a user — returns the conversation id
    public function dmTo(Request $request, User $user)
    {
        $me = $request->user();
        abort_if($user->id === $me->id, 422);
        abort_if($me->hasBlocked($user) || $user->hasBlocked($me), 403);
        $conversation = Conversation::where('is_group', false)
            ->whereHas('participants', fn ($q) => $q->where('users.id', $me->id))
            ->whereHas('participants', fn ($q) => $q->where('users.id', $user->id))
            ->first();
        if (! $conversation) {
            $conversation = Conversation::create(['is_group' => false, 'created_by' => $me->id]);
            $conversation->participants()->attach([$me->id, $user->id]);
        }

        return response()->json(['id' => $conversation->id, 'other' => $this->personJson($user)]);
    }

    // POST /forwards — copy a DM or event-chat message into another chat.
    // Attachments are re-referenced (public disk) or copied local→public for
    // view-once media; reply context and view-once flags do not carry over.
    public function forward(Request $request)
    {
        $data = $request->validate([
            'source_type' => 'required|in:message,event_message',
            'source_id' => 'required|integer',
            'target_type' => 'required|in:conversation,event',
            'target_id' => 'required|integer',
        ]);
        $me = $request->user();

        if ($data['source_type'] === 'message') {
            $src = Message::with('conversation')->find($data['source_id']);
            abort_unless($src?->conversation && $src->conversation->hasParticipant($me), 403);
            // a view-once file can only be forwarded by its sender or after the
            // recipient actually opened it — otherwise it would bypass the once.
            abort_if($src->view_once && $src->user_id !== $me->id && ! $src->consumed_at, 422);
        } else {
            $src = EventMessage::with('event')->find($data['source_id']);
            abort_unless($src?->event && $src->event->canChat($me), 403);
        }
        abort_if($src->deleted_at, 404);
        abort_if(trim((string) $src->body) === '' && ! $src->attachment, 422);

        [$path, $name, $kind] = $this->forwardAttachment($src);
        $attrs = [
            'user_id' => $me->id,
            'body' => Str::limit((string) $src->body, 1000, ''),
            'attachment' => $path,
            'attachment_name' => $name,
            'attachment_kind' => $kind,
            'trim_start' => $src->trim_start,
            'trim_end' => $src->trim_end,
        ];
        $preview = Str::limit($attrs['body'] !== '' ? $attrs['body'] : '📎 attachment', 60);

        if ($data['target_type'] === 'conversation') {
            $target = Conversation::with('participants')->find($data['target_id']);
            abort_unless($target && $target->hasParticipant($me), 403);
            $msg = $target->messages()->create($attrs);

            // notify the other party once per unread burst, unless muted
            $pending = $target->messages()->where('user_id', $me->id)->whereNull('read_at')->count();
            if ($pending === 1) {
                foreach ($target->participants as $p) {
                    if ($p->id !== $me->id && ! $target->mutedFor($p)) {
                        $p->notify(new UniLifeNotification('Forwarded message', "{$me->name}: {$preview}", route('messages.show', $target), 'message'));
                    }
                }
            }
            $msg->load(['sender', 'replyTo.sender']);

            return response()->json(['ok' => true, 'message' => $msg->toChatArray($me)]);
        }

        $target = Event::find($data['target_id']);
        abort_unless($target && $target->canChat($me), 403);
        abort_if($target->status === 'cancelled', 409);
        $msg = $target->chatMessages()->create($attrs);

        $ids = $target->attendees()->pluck('users.id')->push($target->user_id)->unique()
            ->reject(fn ($id) => $id === $me->id);
        $muted = DB::table('event_chat_state')->where('event_id', $target->id)
            ->where('muted', true)->pluck('user_id');
        foreach ($ids->reject(fn ($id) => $muted->contains($id)) as $uid) {
            User::find($uid)?->notify(new UniLifeNotification(
                "{$me->name} in \"{$target->title}\"", $preview,
                route('events.show', $target).'#chat', 'message'));
        }
        $msg->load(['sender', 'replyTo.sender']);

        return response()->json(['ok' => true, 'message' => $msg->toChatArray($me)]);
    }

    // Resolve the forwarded attachment: public-disk paths are re-referenced
    // as-is; view-once files live on the local disk and are copied to public
    // so the forwarded copy renders as a normal attachment.
    private function forwardAttachment(Message|EventMessage $src): array
    {
        if (! $src->attachment) {
            return [null, null, null];
        }
        if ($src instanceof Message && $src->view_once) {
            if (! Storage::disk('local')->exists($src->attachment)) {
                return [null, $src->attachment_name, $src->attachment_kind];
            }
            $new = 'chat/'.Str::lower(Str::random(20)).'.'.pathinfo($src->attachment, PATHINFO_EXTENSION);
            Storage::disk('public')->put($new, Storage::disk('local')->get($src->attachment));

            return [$new, $src->attachment_name, $src->attachment_kind];
        }

        return [$src->attachment, $src->attachment_name, $src->attachment_kind];
    }

    // toggle block — mirrors PeopleController::block for the app
    public function blockUser(Request $request, User $user)
    {
        $me = $request->user();
        abort_if($user->id === $me->id, 422);
        if (! $me->hasBlocked($user)) {
            $me->blockedUsers()->attach($user->id);
            $me->following()->detach($user->id);
            $user->following()->detach($me->id);
        }

        return response()->json(['blocked' => true]);
    }

    // JSON twin of ReportController::store for the app
    public function storeReport(Request $request)
    {
        $data = $request->validate([
            'reportable_type' => 'required|in:user,event,listing,study_question,message,event_message',
            'reportable_id' => 'required|integer',
            'reason' => 'required|string|max:120',
            'details' => 'nullable|string|max:2000',
        ]);

        $map = [
            'user' => User::class,
            'event' => Event::class,
            'listing' => Listing::class,
            'study_question' => StudyQuestion::class,
            'message' => Message::class,
            'event_message' => EventMessage::class,
        ];

        Report::create([
            'reporter_id' => $request->user()->id,
            'reportable_type' => $map[$data['reportable_type']],
            'reportable_id' => $data['reportable_id'],
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
        ]);

        return response()->json(['ok' => true]);
    }

    // ---------- study ----------

    public function study(Request $request)
    {
        $user = $request->user();
        $groupsQuery = StudyGroup::with(['university', 'creator'])->withCount('members')->where('is_public', true);
        if ($request->query('scope', 'campus') === 'campus' && $user->university_id) {
            $groupsQuery->where('university_id', $user->university_id);
        }
        if ($s = $request->query('q')) {
            $groupsQuery->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('description', 'like', "%{$s}%"));
        }
        if ($c = $request->query('course')) {
            $groupsQuery->where('course', 'like', "%{$c}%");
        }
        if ($u = $request->query('university_id')) {
            $groupsQuery->where('university_id', $u);
        }

        $myGroupIds = $user->studyGroups()->pluck('study_groups.id')->flip();
        $questions = StudyQuestion::with(['author.university', 'likes'])->withCount('answers')->latest()->limit(20)->get();
        $partners = User::with('university')->where('id', '!=', $user->id)
            ->when($user->university_id, fn ($q) => $q->where('university_id', $user->university_id))
            ->when($user->course, fn ($q) => $q->where('course', $user->course))
            ->limit(8)->get();

        return response()->json([
            'groups' => $groupsQuery->orderByDesc('members_count')->limit(20)->get()
                ->map(fn ($g) => $this->groupJson($g, isset($myGroupIds[$g->id]))),
            'questions' => $questions->map(fn ($q) => $this->questionJson($q, $user)),
            'partners' => $partners->map(fn ($p) => $this->personJson($p)),
        ]);
    }

    public function joinGroup(Request $request, StudyGroup $group)
    {
        $user = $request->user();
        abort_unless($group->is_public || $group->members()->where('users.id', $user->id)->exists(), 403);
        $isMember = $group->members()->where('users.id', $user->id)->exists();
        $isMember ? $group->members()->detach($user->id)
                  : $group->members()->attach($user->id, ['role' => 'member']);

        return response()->json(['joined' => ! $isMember]);
    }

    public function createGroup(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:2000',
            'cover_image' => 'nullable|image|max:8192',
            'course' => 'nullable|string|max:120',
            'subject' => 'nullable|string|max:120',
            'university_id' => 'nullable|exists:universities,id',
            'is_public' => 'nullable|boolean',
            'next_meeting_at' => 'nullable|date',
        ]);
        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('study-groups', 'public');
        }
        $data['created_by'] = $request->user()->id;
        $data['is_public'] = $request->boolean('is_public', true);
        $group = StudyGroup::create($data);
        $group->members()->attach($request->user()->id, ['role' => 'admin']);

        return response()->json($this->groupJson($group->fresh(['university', 'creator'])->loadCount('members')), 201);
    }

    public function updateGroup(Request $request, StudyGroup $group)
    {
        $user = $request->user();
        abort_unless($group->created_by === $user->id || $group->members()->wherePivot('role', 'admin')->where('users.id', $user->id)->exists(), 403);

        $data = $request->validate([
            'name' => 'sometimes|string|max:120',
            'description' => 'nullable|string|max:2000',
            'course' => 'nullable|string|max:120',
            'subject' => 'nullable|string|max:120',
            'next_meeting_at' => 'nullable|date',
        ]);

        $group->update($data);

        return response()->json($this->groupJson($group->fresh(['university', 'creator'])->loadCount('members')));
    }

    public function questionShow(Request $request, StudyQuestion $question)
    {
        $question->load(['author.university', 'answers.author.university', 'answers.votes', 'likes']);

        return response()->json([
            'question' => $this->questionJson($question, $request->user(), full: true),
            'answers' => $question->answers->map(fn ($a) => $this->answerJson($a, $request->user())),
        ]);
    }

    public function storeQuestion(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'body' => 'required|string|max:4000',
            'course' => 'nullable|string|max:120',
            'subject' => 'nullable|string|max:120',
        ]);
        $q = StudyQuestion::create(array_merge($data, ['user_id' => $request->user()->id]));

        return response()->json(['question' => $this->questionJson($q->load('author.university'), $request->user())], 201);
    }

    public function storeAnswer(Request $request, StudyQuestion $question)
    {
        abort_if($question->isClosed(), 403, 'This question is closed.');
        $data = $request->validate(['body' => 'required|string|max:4000']);
        $answer = $question->answers()->create(array_merge($data, ['user_id' => $request->user()->id]));

        if ($question->user_id !== $request->user()->id) {
            $question->author->notify(new UniLifeNotification(
                'New answer', "{$request->user()->name} answered: {$question->title}",
                route('study.questions.show', $question), 'book'
            ));
        }

        return response()->json(['answer' => $this->answerJson($answer->load('author.university'), $request->user())], 201);
    }

    public function likeQuestion(Request $request, StudyQuestion $question)
    {
        $user = $request->user();
        $liked = $question->likes()->where('users.id', $user->id)->exists();
        $liked ? $question->likes()->detach($user->id) : $question->likes()->attach($user->id);
        $question->update(['like_count' => $question->likes()->count()]);

        return response()->json(['liked' => ! $liked, 'likes_count' => $question->like_count]);
    }

    public function closeQuestion(Request $request, StudyQuestion $question)
    {
        abort_unless($question->user_id === $request->user()->id, 403);
        $question->update(['closed_at' => $question->isClosed() ? null : now()]);

        return response()->json(['closed' => $question->isClosed()]);
    }

    public function upvoteAnswer(Request $request, StudyAnswer $answer)
    {
        $user = $request->user();
        $voted = $answer->votes()->where('users.id', $user->id)->exists();
        $voted ? $answer->votes()->detach($user->id) : $answer->votes()->attach($user->id);
        $answer->update(['upvote_count' => $answer->votes()->count()]);

        return response()->json(['upvoted' => ! $voted, 'upvotes_count' => $answer->upvote_count]);
    }

    // ---------- plans / notifications ----------

    public function plans(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'going' => $user->goingEvents()->with('university')->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->get()->map(fn ($e) => $this->eventJson($e, $user)),
            'play' => $user->playEvents()->with('university')->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->get()->map(fn ($e) => $this->eventJson($e, $user)),
            'saved_events' => $user->savedEvents()->with('university')->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->get()->map(fn ($e) => $this->eventJson($e, $user)),
            'my_events' => $user->events()->with('university')->orderByDesc('starts_at')->limit(10)->get()->map(fn ($e) => $this->eventJson($e, $user)),
            'study_groups' => $user->studyGroups()->withCount('members')->get()->map(fn ($g) => ['id' => $g->id, 'name' => $g->name, 'members_count' => $g->members_count]),
            'saved_listings' => $user->savedListings()->with('seller')->where('status', 'active')->get()->map(fn ($l) => $this->listingJson($l)),
        ]);
    }

    public function notifications(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->latest()->limit(40)->get()->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->data['title'] ?? 'Notification',
                'body' => $n->data['body'] ?? '',
                'url' => $n->data['url'] ?? null,
                'type' => $n->data['type'] ?? 'general',
                'read' => (bool) $n->read_at,
                'time' => $n->created_at?->diffForHumans(short: true),
            ]),
        ]);
    }

    public function markNotificationsRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['ok' => true]);
    }

    // ---------- json shapers ----------

    private function groupJson(StudyGroup $g, ?bool $joined = null): array
    {
        return [
            'id' => $g->id,
            'name' => $g->name,
            'description' => $g->description,
            'cover' => $g->coverUrl(),
            'course' => $g->course,
            'subject' => $g->subject,
            'university' => $g->university?->short_name ?? $g->university?->name,
            'members_count' => $g->members_count ?? $g->members()->count(),
            'creator' => $g->creator?->name,
            'is_public' => (bool) $g->is_public,
            'next_meeting_at' => $g->next_meeting_at?->toIso8601String(),
            'calendar_url' => $g->calendarUrl(),
            'joined' => $joined,
        ];
    }

    private function questionJson(StudyQuestion $q, ?User $user = null, bool $full = false): array
    {
        $out = [
            'id' => $q->id,
            'title' => $q->title,
            'body' => $full ? $q->body : Str::limit($q->body, 140),
            'course' => $q->course,
            'subject' => $q->subject,
            'answers_count' => $q->answers_count ?? $q->answers()->count(),
            'likes_count' => $q->like_count,
            'is_closed' => $q->isClosed(),
            'author' => $q->author ? [
                'id' => $q->author->id, 'name' => $q->author->name, 'username' => $q->author->username,
                'avatar' => $this->mediaUrl($q->author->avatar),
                'university' => $q->author->university?->short_name ?? $q->author->university?->name,
            ] : null,
            'time' => $q->created_at?->diffForHumans(short: true),
        ];
        if ($user) {
            $out['liked'] = $q->relationLoaded('likes')
                ? $q->likes->contains('id', $user->id)
                : $q->likes()->where('users.id', $user->id)->exists();
            $out['is_mine'] = $q->user_id === $user->id;
        }
        if ($full) {
            $out['closed_at'] = $q->closed_at?->toIso8601String();
            $out['created_at'] = $q->created_at?->toIso8601String();
        }

        return $out;
    }

    private function answerJson(StudyAnswer $a, ?User $user = null): array
    {
        $out = [
            'id' => $a->id,
            'body' => $a->body,
            'upvotes_count' => $a->upvote_count,
            'author' => $a->author ? [
                'id' => $a->author->id, 'name' => $a->author->name, 'username' => $a->author->username,
                'avatar' => $this->mediaUrl($a->author->avatar),
                'university' => $a->author->university?->short_name ?? $a->author->university?->name,
            ] : null,
            'time' => $a->created_at?->diffForHumans(short: true),
        ];
        if ($user) {
            $out['upvoted'] = $a->relationLoaded('votes')
                ? $a->votes->contains('id', $user->id)
                : $a->votes()->where('users.id', $user->id)->exists();
        }

        return $out;
    }

    private function userJson(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'username' => $u->username,
            'email' => $u->email,
            'email_verified' => $u->hasVerifiedEmail(),
            'avatar' => $this->mediaUrl($u->avatar),
            'cover_photo' => $this->mediaUrl($u->cover_photo),
            'bio' => $u->bio,
            'fun_fact' => $u->fun_fact,
            'interests' => $u->interests,
            'course' => $u->course,
            'year_of_study' => $u->year_of_study,
            'gender' => $u->gender,
            'profile_visibility' => $u->profile_visibility,
            'story_privacy' => $u->story_privacy ?? 'everyone',
            'university' => $u->university ? ['id' => $u->university->id, 'name' => $u->university->name, 'short_name' => $u->university->short_name] : null,
            'campus' => $u->campus ? ['id' => $u->campus->id, 'name' => $u->campus->name] : null,
            'county' => $u->county ? ['id' => $u->county->id, 'name' => $u->county->name] : null,
            'is_verified' => (bool) $u->is_verified,
            'role' => $u->role,
        ];
    }

    private function postJson(Post $p, User $me): array
    {
        return [
            'id' => $p->id,
            'body' => $p->body,
            'images' => $p->mediaUrl(),
            'video' => $p->video ? $this->mediaUrl($p->video) : null,
            'is_mine' => $p->user_id === $me->id,
            'likes_count' => $p->likes_count ?? $p->likes()->count(),
            'liked' => $me->likedPosts()->where('posts.id', $p->id)->exists(),
            'user' => $p->user ? $this->personJson($p->user) : null,
            'time' => $p->created_at?->diffForHumans(short: true),
            'comments' => $p->comments->map(fn ($c) => [
                'id' => $c->id, 'body' => $c->body,
                'is_mine' => $c->user_id === $me->id,
                'user' => $c->user ? $this->personJson($c->user) : null,
                'time' => $c->created_at?->diffForHumans(short: true),
            ])->values(),
        ];
    }

    private function storyJson(Story $s): array
    {
        $me = request()->user();
        $mine = $me && $s->user_id === $me->id;

        return [
            'id' => $s->id,
            'media' => $s->mediaUrl(),
            'media_type' => $s->media_type,
            'is_mine' => (bool) $mine,
            'views_count' => $s->views_count ?? $s->views()->count(),
            'viewed' => $me ? $s->views()->where('user_id', $me->id)->exists() : false,
            'viewers' => $mine ? $s->viewers()->get()->map(fn ($v) => $this->personJson($v) + [
                'viewed_at' => $v->pivot->viewed_at,
            ])->values() : null,
            'time' => $s->created_at?->diffForHumans(short: true),
            'user' => $s->user ? $this->personJson($s->user) : null,
        ];
    }

    private function personJson(User $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'username' => $p->username,
            'avatar' => $this->mediaUrl($p->avatar),
            'cover_photo' => $this->mediaUrl($p->cover_photo),
            'course' => $p->course,
            'year_of_study' => $p->year_of_study,
            'bio' => $p->bio,
            'fun_fact' => $p->fun_fact,
            'interests' => $p->interests,
            'online' => $p->last_seen_at && $p->last_seen_at->gt(now()->subSeconds(90)),
            'university' => $p->university?->short_name ?? $p->university?->name,
            'county' => $p->county?->name,
            'is_verified' => (bool) $p->is_verified,
            'followers_count' => $p->followers_count ?? null,
            'following_count' => $p->following_count ?? null,
        ];
    }

    private function eventJson(Event $e, ?User $user = null, bool $full = false): array
    {
        $out = [
            'id' => $e->id,
            'title' => $e->title,
            'category' => $e->category,
            'venue' => $e->venue,
            'venue_id' => $e->venue_id,
            'is_editors_pick' => (bool) $e->is_editors_pick,
            'starts_at' => $e->starts_at?->toIso8601String(),
            'starts_label' => $e->starts_at?->format('D, j M · g:i A'),
            'university' => $e->university?->short_name ?? $e->university?->name,
            'organizer' => $e->organizer?->name,
            'attendees_count' => $e->attendees_count ?? $e->attendees()->count(),
            'cover' => $e->coverUrl(),
            'images' => array_map(fn (string $path) => $this->mediaUrl($path), $e->galleryImagePaths()),
            'image_paths' => $e->galleryImagePaths(),
            'cover_video' => $this->mediaUrl($e->cover_video),
            'calendar_url' => $e->calendarUrl(),
            'is_free' => ! (bool) $e->is_paid,
            'price' => $e->price,
        ];
        if ($user) {
            $out['status'] = $e->userStatus($user);
            $out['in_play'] = $e->inPlay($user);
        }
        if ($full) {
            $out['description'] = $e->description;
            $out['venue_place'] = $e->venuePlace ? [
                'id' => $e->venuePlace->id,
                'name' => $e->venuePlace->name,
                'location' => $e->venuePlace->location,
            ] : null;
            $out['is_mine'] = $user ? $e->user_id === $user->id : false;
            $out['ends_at'] = $e->ends_at?->toIso8601String();
            $out['location'] = $e->location;
            $out['max_participants'] = $e->max_participants;
            $out['eligibility'] = $e->eligibility;
            $out['visibility'] = $e->visibility ?? 'public';
            $out['is_paid'] = (bool) $e->is_paid;
            $out['university_id'] = $e->university_id;
            if ($user) {
                $out['can_access'] = $e->canAccess($user);
                $jr = $e->joinRequestFor($user);
                $out['join_request'] = $jr?->status;
            }
            if ($user && $e->user_id === $user->id) {
                $out['invitees'] = $e->invitees()->orderBy('name')->get()
                    ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'avatar' => $this->mediaUrl($u->avatar)])->all();
                $out['pending_requests'] = $e->joinRequests()->with('user.university')->where('status', 'pending')->latest()->get()
                    ->map(fn ($r) => ['id' => $r->user->id, 'name' => $r->user->name, 'avatar' => $this->mediaUrl($r->user->avatar), 'university' => $r->user->university?->short_name ?? $r->user->university?->name])->all();
            }
        }

        return $out;
    }

    private function venueJson(Venue $v): array
    {
        return [
            'id' => $v->id,
            'name' => $v->name,
            'location' => $v->location,
            'description' => $v->description,
            'is_featured' => (bool) $v->is_featured,
            'university' => $v->university?->short_name ?? $v->university?->name,
            'upcoming_events_count' => $v->upcoming_events_count ?? $v->upcomingEvents()->count(),
        ];
    }

    private function listingJson(Listing $l): array
    {
        $photo = $l->firstImage();

        return [
            'id' => $l->id,
            'title' => $l->title,
            'description' => $l->description,
            'price' => $l->price,
            'category' => $l->category,
            'type' => $l->type ?? 'product',
            'condition' => $l->condition,
            'price_unit' => $l->price_unit,
            'price_suffix' => $l->priceSuffix(),
            'negotiable' => (bool) $l->negotiable,
            'is_sold' => $l->status === 'sold',
            'photo' => $this->mediaUrl($photo),
            'images' => array_map(fn (string $path) => $this->mediaUrl($path), $l->images ?: []),
            'image_paths' => array_values($l->images ?: []),
            'cover_video' => $this->mediaUrl($l->cover_video),
            'seller' => $l->seller ? [
                'id' => $l->seller->id, 'name' => $l->seller->name, 'username' => $l->seller->username,
                'avatar' => $this->mediaUrl($l->seller->avatar),
                'university' => $l->seller->university?->short_name ?? $l->seller->university?->name,
            ] : null,
            'university' => $l->university?->short_name ?? $l->university?->name,
            'university_id' => $l->university_id,
            'pickup_location' => $l->pickup_location,
            'reviews_count' => $l->reviews_count ?? $l->reviews()->count(),
            'rating_avg' => $l->reviews_avg_rating !== null ? round((float) $l->reviews_avg_rating, 1) : null,
            'time' => $l->created_at?->diffForHumans(short: true),
        ];
    }

    private function reviewJson(ListingReview $r, User $user): array
    {
        return [
            'id' => $r->id,
            'rating' => $r->rating,
            'body' => $r->body,
            'is_mine' => $r->user_id === $user->id,
            'reviewer' => $r->reviewer ? [
                'id' => $r->reviewer->id,
                'name' => $r->reviewer->name,
                'username' => $r->reviewer->username,
                'avatar' => $this->mediaUrl($r->reviewer->avatar),
            ] : null,
            'seller_reply' => $r->seller_reply,
            'seller_reply_at' => $r->seller_reply_at?->toIso8601String(),
            'time' => $r->created_at?->diffForHumans(short: true),
        ];
    }

    private function prepareEventGalleryInput(Request $request): bool
    {
        if (! $request->hasFile('gallery_images') && $request->hasFile('cover_image')) {
            $request->files->set('gallery_images', [$request->file('cover_image')]);
        }

        return $request->hasFile('gallery_images')
            || $request->request->has('kept_images')
            || $request->request->has('cover_key')
            || $request->boolean('gallery_touched');
    }

    private function deleteEventMedia(Event $event): void
    {
        foreach (array_unique(array_filter([$event->cover_image, ...$event->galleryImagePaths()])) as $path) {
            if (! str_starts_with($path, 'images/')) {
                Storage::disk('public')->delete($path);
            }
        }
        CoverVideos::delete($event->cover_video);
    }

    private function deleteListingMedia(Listing $listing): void
    {
        foreach (array_filter($listing->images ?: []) as $path) {
            if (! str_starts_with($path, 'images/')) {
                Storage::disk('public')->delete($path);
            }
        }
        CoverVideos::delete($listing->cover_video);
    }

    private function mediaUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'images/') ? asset($path) : url(Storage::url($path));
    }

    private function uniqueUsername(string $email, ?string $name): string
    {
        $base = Str::slug(Str::before($email, '@')) ?: (Str::slug((string) $name) ?: 'student');
        $base = Str::limit($base, 20, '');
        $candidate = $base;
        while (User::where('username', $candidate)->exists()) {
            $candidate = $base.Str::lower(Str::random(4));
        }

        return $candidate;
    }
}
