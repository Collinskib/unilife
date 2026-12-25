<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventJoinRequest;
use App\Models\Listing;
use App\Models\University;
use App\Models\User;
use App\Models\Venue;
use App\Notifications\UniLifeNotification;
use App\Support\CoverVideos;
use App\Support\GalleryImages;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $scope = $request->query('scope', 'campus'); // campus | all
        $category = $request->query('category');
        $search = $request->query('q');
        $monthParam = $request->query('month');
        $monthDate = null;
        if ($monthParam && preg_match('/^(\d{4})-(\d{2})$/', $monthParam, $m)) {
            $monthDate = Carbon::create((int) $m[1], (int) $m[2], 1)->startOfMonth();
        }

        $query = Event::with(['organizer', 'university'])
            ->withCount('attendees')
            ->where('status', 'active')
            ->where('starts_at', '>=', now()->subDay())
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

        if ($scope === 'campus' && $user->university_id) {
            $query->where(function ($q) use ($user) {
                $q->where('university_id', $user->university_id)
                    ->orWhere('eligibility', 'all');
            });
        }
        $picksOnly = $request->boolean('picks');
        if ($category) {
            $query->where('category', $category);
        }
        if ($picksOnly) {
            $query->where('is_editors_pick', true);
        }
        if ($search) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('venue', 'like', "%{$search}%"));
        }
        if ($monthDate) {
            $query->whereYear('starts_at', $monthDate->year)->whereMonth('starts_at', $monthDate->month);
        }

        $events = $query->orderByDesc('attendees_count')->orderBy('starts_at')->paginate(12)->withQueryString();

        $statuses = $events->getCollection()->mapWithKeys(fn ($e) => [$e->id => $e->userStatus($user)]);
        $playIds = $events->getCollection()->filter(fn ($e) => $e->inPlay($user))->keys();

        $filtered = (bool) ($category || $search || $monthDate || $picksOnly);
        $picks = $weekendEvents = $suggestions = $marketListings = $universities = collect();
        $followingIds = collect();
        $planCounts = ['going' => 0, 'saved' => 0, 'groups' => 0, 'savedListings' => 0];

        if (! $filtered) {
            $picks = Event::with(['organizer', 'university'])->withCount('attendees')
                ->where('status', 'active')->where('is_editors_pick', true)
                ->where('starts_at', '>=', now()->subDay())
                ->orderBy('starts_at')->limit(8)->get();
            [$ws, $we] = Event::weekendRange();
            $weekendEvents = Event::with(['organizer', 'university'])->withCount('attendees')
                ->where('status', 'active')
                ->whereBetween('starts_at', [$ws, $we])
                ->orderBy('starts_at')->limit(10)->get();

            // Dashboard rails: people you may know, marketplace picks, plan counts
            $blockedIds = DB::table('blocks')->where('blocker_id', $user->id)->pluck('blocked_id')
                ->merge(DB::table('blocks')->where('blocked_id', $user->id)->pluck('blocker_id'));
            $followingIds = $user->following()->pluck('followed_id')->flip();
            $suggestions = User::with('university')->withCount('followers')
                ->where('users.id', '!=', $user->id)
                ->whereNotIn('users.id', $blockedIds)
                ->whereNotIn('users.id', $user->following()->pluck('followed_id'))
                ->where('profile_visibility', '!=', 'private')
                ->when($user->university_id, fn ($q) => $q->where('university_id', $user->university_id))
                ->orderByDesc('is_verified')->orderByDesc('followers_count')->orderBy('name')
                ->limit(8)->get();

            $marketListings = Listing::with('seller')->where('status', 'active')
                ->when($user->university_id, fn ($q) => $q->orderByRaw('CASE WHEN university_id = ? THEN 0 ELSE 1 END', [$user->university_id]))
                ->latest()->limit(3)->get();

            $universities = University::orderBy('name')->get(['id', 'name', 'short_name']);

            $planCounts = [
                'going' => $user->goingEvents()->where('starts_at', '>=', now()->subDay())->count(),
                'saved' => $user->savedEvents()->where('starts_at', '>=', now()->subDay())->count(),
                'groups' => $user->studyGroups()->count(),
                'savedListings' => $user->savedListings()->where('status', 'active')->count(),
            ];

            $pulseWeek = Event::where('status', 'active')
                ->whereBetween('starts_at', [now(), now()->addWeek()])->count();
            $pulseActive = User::where('last_seen_at', '>=', now()->subDay())->count();
            $pulseCats = Event::where('status', 'active')->where('starts_at', '>=', now())
                ->selectRaw('category, count(*) as c')->groupBy('category')
                ->orderByDesc('c')->limit(3)->pluck('category');
        }

        return view('events.index', [
            'events' => $events,
            'statuses' => $statuses,
            'playIds' => $playIds,
            'picks' => $picks,
            'weekendEvents' => $weekendEvents,
            'dashboard' => ! $filtered,
            'suggestions' => $suggestions,
            'followingIds' => $followingIds,
            'marketListings' => $marketListings,
            'universities' => $universities,
            'planCounts' => $planCounts,
            'pulseWeek' => $pulseWeek ?? 0,
            'pulseActive' => $pulseActive ?? 0,
            'pulseCats' => $pulseCats ?? collect(),
            'categories' => Event::CATEGORIES,
            'scope' => $scope,
            'category' => $category,
            'search' => $search,
            'month' => $monthDate?->format('Y-m'),
            'monthLabel' => $monthDate?->format('F Y'),
            'prevMonth' => $monthDate?->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $monthDate?->copy()->addMonth()->format('Y-m'),
            'monthOptions' => collect(range(-1, 11))
                ->map(fn ($i) => now()->addMonths($i)->startOfMonth())
                ->unique()->sort()->values(),
        ]);
    }

    public function create()
    {
        return view('events.create', [
            'categories' => Event::CATEGORIES,
            'universities' => University::orderBy('name')->get(),
            'venues' => Venue::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'description' => 'nullable|string|max:4000',
            'category' => 'required|string',
            'starts_at' => ['required', 'date', function ($attribute, $value, $fail) {
                if (strtotime($value) !== false && \Carbon\Carbon::parse($value)->lt(now()->subMinutes(5))) {
                    $fail('The event start time cannot be in the past.');
                }
            }],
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
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'gallery_images' => 'nullable|array|max:5',
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'kept_images' => 'nullable|array',
            'kept_images.*' => 'string|max:255',
            'cover_key' => 'nullable|string|max:255',
        ] + CoverVideos::rules());

        unset($data['kept_images'], $data['cover_key'], $data['cover_video'], $data['cover_video_duration'], $data['remove_cover_video']);

        $data['user_id'] = $request->user()->id;
        $data['is_paid'] = $request->boolean('is_paid');
        $this->prepareGalleryInput($request);
        $gallery = GalleryImages::store($request, 'gallery_images', 'events');
        $data['gallery_images'] = $gallery;
        $data['cover_image'] = $gallery[0] ?? null;
        $data['cover_video'] = CoverVideos::store($request, 'events/covers');

        $event = Event::create($data);
        DB::table('event_user')->insert(['event_id' => $event->id, 'user_id' => $event->user_id, 'type' => 'going', 'created_at' => now(), 'updated_at' => now()]);

        return redirect()->route('events.show', $event)->with('status', 'Event created!');
    }

    public function show(Event $event)
    {
        $user = auth()->user();
        // Invite-only events are viewable via the direct link; access (RSVP/chat)
        // still requires an invite. Non-invited viewers can request to join.
        $event->load(['organizer.university', 'university', 'venuePlace'])->loadCount('attendees');
        $going = $event->attendees()->with('university')->limit(12)->get();

        return view('events.show', [
            'event' => $event,
            'status' => $event->userStatus($user),
            'saved' => $event->savers()->where('users.id', $user->id)->exists(),
            'inPlay' => $event->inPlay($user),
            'going' => $going,
            'isOrganizer' => $event->user_id === $user->id,
            'canChat' => $event->canChat($user),
            'canAccess' => $event->canAccess($user),
            'joinRequest' => $event->joinRequestFor($user),
            'chatMuted' => (bool) \DB::table('event_chat_state')
                ->where('event_id', $event->id)->where('user_id', $user->id)->value('muted'),
            'invitees' => $event->user_id === $user->id ? $event->invitees()->orderBy('name')->get() : collect(),
            'pendingRequests' => $event->user_id === $user->id
                ? $event->joinRequests()->with('user.university')->where('status', 'pending')->latest()->get()
                : collect(),
            'universities' => $event->user_id === $user->id ? University::orderBy('name')->get() : collect(),
        ]);
    }

    public function edit(Event $event)
    {
        abort_unless($event->user_id === auth()->id() || auth()->user()->role === 'admin', 403);

        return view('events.edit', [
            'event' => $event,
            'categories' => Event::CATEGORIES,
            'universities' => University::orderBy('name')->get(),
            'venues' => Venue::active()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Event $event)
    {
        abort_unless($event->user_id === $request->user()->id || $request->user()->role === 'admin', 403);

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
            'price' => 'nullable|numeric|min:0',
            'eligibility' => 'required|in:own_university,all',
            'visibility' => 'nullable|in:public,invite',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'gallery_images' => 'nullable|array|max:5',
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'kept_images' => 'nullable|array',
            'kept_images.*' => 'string|max:255',
            'cover_key' => 'nullable|string|max:255',
        ] + CoverVideos::rules());

        unset($data['kept_images'], $data['cover_key'], $data['cover_video'], $data['cover_video_duration'], $data['remove_cover_video']);

        $data['is_paid'] = $request->boolean('is_paid');
        if ($this->prepareGalleryInput($request)) {
            $gallery = GalleryImages::store($request, 'gallery_images', 'events', $event->galleryImagePaths());
            $data['gallery_images'] = $gallery;
            $data['cover_image'] = $gallery[0] ?? null;
        } else {
            unset($data['gallery_images'], $data['cover_image']);
        }

        $data['cover_video'] = CoverVideos::store($request, 'events/covers', $event->cover_video);
        $event->update($data);

        foreach ($event->attendees()->where('users.id', '!=', $event->user_id)->get() as $attendee) {
            $attendee->notify(new UniLifeNotification(
                'Event updated', "{$event->title} details changed — check the latest info.",
                route('events.show', $event), 'calendar'
            ));
        }

        return redirect()->route('events.show', $event)->with('status', 'Event updated.');
    }

    public function destroy(Event $event)
    {
        abort_unless($event->user_id === auth()->id() || auth()->user()->role === 'admin', 403);

        foreach ($event->attendees()->where('users.id', '!=', $event->user_id)->get() as $attendee) {
            $attendee->notify(new UniLifeNotification(
                'Event deleted', "{$event->title} was deleted by the organizer.",
                route('events.index'), 'calendar'
            ));
        }

        $this->deleteEventMedia($event);
        $event->delete();

        return redirect()->route('events.index')->with('status', 'Event deleted.');
    }

    public function cancel(Event $event)
    {
        abort_unless($event->user_id === auth()->id() || auth()->user()->role === 'admin', 403);
        $event->update(['status' => 'cancelled']);
        foreach ($event->attendees()->where('users.id', '!=', $event->user_id)->get() as $attendee) {
            $attendee->notify(new UniLifeNotification(
                'Event cancelled', "{$event->title} has been cancelled by the organizer.",
                route('events.index'), 'calendar'
            ));
        }

        return redirect()->route('events.index')->with('status', 'Event cancelled.');
    }

    /**
     * People picker for invitations: friends (organizer follows), filtered by
     * university, free-text search — or any combination of those.
     */
    public function invitePicker(Request $request, Event $event)
    {
        $user = $request->user();
        abort_unless($event->user_id === $user->id || $user->role === 'admin', 403);

        $blockedIds = DB::table('blocks')->where('blocker_id', $user->id)->pluck('blocked_id')
            ->merge(DB::table('blocks')->where('blocked_id', $user->id)->pluck('blocker_id'));

        $query = User::with('university')
            ->where('users.id', '!=', $user->id)
            ->whereNotIn('users.id', $blockedIds)
            ->where('profile_visibility', '!=', 'private');

        if ($request->query('source') === 'friends') {
            $query->whereIn('users.id', $user->following()->select('followed_id'));
        }
        if ($u = $request->query('university_id')) {
            $query->where('university_id', $u);
        }
        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('username', 'like', "%{$q}%"));
        }

        return response()->json($query->orderBy('name')->limit(20)->get()->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'sub' => trim(($p->course ? $p->course.' · ' : '').($p->university?->displayName() ?? ''), ' ·'),
            'avatar' => $p->avatar ? Storage::url($p->avatar) : null,
            'initials' => $p->initials(),
        ]));
    }

    public function invite(Request $request, Event $event)
    {
        abort_unless($event->user_id === $request->user()->id || $request->user()->role === 'admin', 403);
        $data = $request->validate(['user_id' => 'required|exists:users,id']);
        $invitee = User::findOrFail($data['user_id']);
        abort_if($invitee->id === $event->user_id, 422, 'You organize this event.');

        DB::table('event_invites')->updateOrInsert(
            ['event_id' => $event->id, 'user_id' => $invitee->id],
            ['invited_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]
        );
        $invitee->notify(new UniLifeNotification(
            'You\'re invited', "{$request->user()->name} invited you to {$event->title}.",
            route('events.show', $event), 'calendar'
        ));

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'invitee' => ['id' => $invitee->id, 'name' => $invitee->name, 'avatar' => $invitee->avatar ? Storage::url($invitee->avatar) : null, 'initials' => $invitee->initials()]])
            : back()->with('status', "{$invitee->name} invited.");
    }

    public function revokeInvite(Request $request, Event $event, User $user)
    {
        abort_unless($event->user_id === $request->user()->id || $request->user()->role === 'admin', 403);

        DB::table('event_invites')->where(['event_id' => $event->id, 'user_id' => $user->id])->delete();
        // Revoking cuts access completely — participation rows go too.
        DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id])->delete();

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : back()->with('status', "Invite revoked for {$user->name}.");
    }

    public function joinRequest(Request $request, Event $event)
    {
        $user = $request->user();
        abort_unless(($event->visibility ?? 'public') === 'invite', 422, 'This event is public.');
        abort_if($event->canAccess($user), 422, 'You already have access.');

        $existing = EventJoinRequest::where(['event_id' => $event->id, 'user_id' => $user->id])->first();
        if ($existing && $existing->status === 'pending') {
            return back()->with('status', 'Your request is already pending.');
        }
        EventJoinRequest::updateOrCreate(
            ['event_id' => $event->id, 'user_id' => $user->id],
            ['status' => 'pending']
        );
        $event->organizer->notify(new UniLifeNotification(
            'Join request', "{$user->name} asked to join {$event->title}.",
            route('events.show', $event).'#invitesec', 'users'
        ));

        return back()->with('status', 'Request sent — the organizer will review it.');
    }

    public function approveJoinRequest(Request $request, Event $event, User $user)
    {
        $me = $request->user();
        abort_unless($event->user_id === $me->id || $me->role === 'admin', 403);

        EventJoinRequest::where(['event_id' => $event->id, 'user_id' => $user->id])->delete();
        DB::table('event_invites')->updateOrInsert(
            ['event_id' => $event->id, 'user_id' => $user->id],
            ['invited_by' => $me->id, 'created_at' => now(), 'updated_at' => now()]
        );
        $user->notify(new UniLifeNotification(
            'Request approved', "{$me->name} approved your request to join {$event->title}.",
            route('events.show', $event), 'calendar'
        ));

        return response()->json(['ok' => true, 'invitee' => ['id' => $user->id, 'name' => $user->name, 'avatar' => $user->avatar ? Storage::url($user->avatar) : null]]);
    }

    public function declineJoinRequest(Request $request, Event $event, User $user)
    {
        $me = $request->user();
        abort_unless($event->user_id === $me->id || $me->role === 'admin', 403);

        EventJoinRequest::where(['event_id' => $event->id, 'user_id' => $user->id])
            ->update(['status' => 'declined']);
        $user->notify(new UniLifeNotification(
            'Request declined', "Your request to join {$event->title} was declined.",
            null, 'calendar'
        ));

        return response()->json(['ok' => true]);
    }

    public function attendees(Event $event)
    {
        abort_unless($event->user_id === auth()->id() || auth()->user()->role === 'admin', 403);

        return view('events.attendees', ['event' => $event->load('attendees.university')]);
    }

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
            if ($type === 'going' && $event->isFull()) {
                return $request->expectsJson()
                    ? response()->json(['ok' => false, 'error' => 'This event is full.'], 422)
                    : back()->with('error', 'This event is full.');
            }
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

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'active' => ! $exists])
            : back();
    }

    public function save(Event $event)
    {
        $user = auth()->user();
        $exists = DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'saved'])->exists();
        $exists
            ? DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'saved'])->delete()
            : DB::table('event_user')->insert(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'saved', 'created_at' => now(), 'updated_at' => now()]);

        return request()->expectsJson()
            ? response()->json(['ok' => true, 'active' => ! $exists])
            : back();
    }

    public function play(Request $request, Event $event)
    {
        $user = $request->user();
        $exists = DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'play'])->exists();
        $exists
            ? DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'play'])->delete()
            : DB::table('event_user')->insert(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'play',
                'sort_order' => ((int) (DB::table('event_user')->where(['user_id' => $user->id, 'type' => 'play'])->max('sort_order') ?? -1)) + 1,
                'created_at' => now(), 'updated_at' => now()]);

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'active' => ! $exists])
            : back();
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

    private function prepareGalleryInput(Request $request): bool
    {
        if (! $request->hasFile('gallery_images') && $request->hasFile('cover_image')) {
            $request->files->set('gallery_images', [$request->file('cover_image')]);
        }

        return $request->hasFile('gallery_images')
            || $request->request->has('kept_images')
            || $request->request->has('cover_key')
            || $request->boolean('gallery_touched');
    }
}
