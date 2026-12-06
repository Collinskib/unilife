<?php

namespace App\Http\Controllers;

use App\Models\County;
use App\Models\University;
use App\Models\User;
use App\Notifications\UniLifeNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PeopleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $search = $request->query('q');
        $universityId = $request->query('university_id');
        $countyId = $request->query('county_id');
        $course = $request->query('course');
        $year = $request->query('year');
        $scope = $request->query('scope', 'all');

        $blockedIds = DB::table('blocks')
            ->where('blocker_id', $user->id)->pluck('blocked_id')
            ->merge(DB::table('blocks')->where('blocked_id', $user->id)->pluck('blocker_id'));

        $query = User::with(['university', 'county'])
            ->where('users.id', '!=', $user->id)
            ->whereNotIn('users.id', $blockedIds)
            ->where('profile_visibility', '!=', 'private');

        if ($scope === 'campus' && $user->university_id) {
            $query->where('university_id', $user->university_id);
        }
        if ($search) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"));
        }
        if ($universityId) {
            $query->where('university_id', $universityId);
        }
        if ($countyId) {
            $query->where('county_id', $countyId);
        }
        if ($course) {
            $query->where('course', 'like', "%{$course}%");
        }
        if ($year) {
            $query->where('year_of_study', $year);
        }

        $followingIds = $user->following()->pluck('followed_id')->flip();

        $people = $query->whereNotIn('users.id', $followingIds->keys())
            ->withCount('followers')
            ->orderByRaw('CASE WHEN university_id = ? THEN 0 ELSE 1 END', [$user->university_id ?? 0])
            ->orderByDesc('is_verified')->orderBy('name')->paginate(12)->withQueryString();

        // People You May Know: same campus or shared events, shared context first
        $sharedCounts = DB::table('event_user')
            ->whereIn('type', ['going', 'interested', 'play'])
            ->whereIn('event_id', DB::table('event_user')
                ->where('user_id', $user->id)->whereIn('type', ['going', 'interested', 'play'])
                ->select('event_id'))
            ->where('user_id', '!=', $user->id)
            ->select('user_id', DB::raw('COUNT(DISTINCT event_id) as shared'))
            ->groupBy('user_id')->pluck('shared', 'user_id');

        $following = $user->following()->pluck('followed_id');
        $candidates = User::with('university')->withCount('followers')
            ->where('users.id', '!=', $user->id)
            ->whereNotIn('users.id', $blockedIds)
            ->whereNotIn('users.id', $following)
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
            ->take(6)->values()
            ->each(function ($u) use ($sharedCounts, $user) {
                $u->shared_events = $sharedCounts[$u->id] ?? 0;
                $u->same_campus = $user->university_id && $u->university_id === $user->university_id;
            });

        if ($suggestions->isEmpty()) {
            $suggestions = User::with('university')->withCount('followers')
                ->where('users.id', '!=', $user->id)
                ->whereNotIn('users.id', $blockedIds)
                ->whereNotIn('users.id', $following)
                ->where('profile_visibility', '!=', 'private')
                ->orderByDesc('followers_count')->limit(6)->get()
                ->each(function ($u) use ($user) {
                    $u->shared_events = 0;
                    $u->same_campus = $user->university_id && $u->university_id === $user->university_id;
                });
        }

        $people->getCollection()->each(function ($u) use ($sharedCounts, $user) {
            $u->shared_events = $sharedCounts[$u->id] ?? 0;
            $u->same_campus = $user->university_id && $u->university_id === $user->university_id;
        });

        return view('people.index', [
            'people' => $people,
            'followingIds' => $followingIds,
            'suggestions' => $suggestions,
            'universities' => University::orderBy('name')->get(),
            'counties' => County::orderBy('name')->get(),
            'filters' => compact('search', 'universityId', 'countyId', 'course', 'year', 'scope'),
        ]);
    }

    public function friends(Request $request)
    {
        $user = $request->user();
        $blockedIds = DB::table('blocks')
            ->where('blocker_id', $user->id)->pluck('blocked_id')
            ->merge(DB::table('blocks')->where('blocked_id', $user->id)->pluck('blocker_id'));

        $friends = $user->following()
            ->with(['university', 'county'])
            ->where('profile_visibility', '!=', 'private')
            ->whereNotIn('users.id', $blockedIds)
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        return view('people.friends', ['friends' => $friends]);
    }

    public function show(User $user)
    {
        $me = auth()->user();
        $user->load(['university', 'campus', 'county'])->loadCount(['followers', 'following']);
        $events = $user->events()->where('status', 'active')->where('starts_at', '>=', now())->orderBy('starts_at')->limit(6)->get();
        $listings = $user->listings()->where('status', 'active')->latest()->limit(6)->get();

        $posts = $user->posts()->with(['user', 'comments.user'])->withCount('likes')->latest()->paginate(10);
        $likedIds = $me->likedPosts()->whereIn('posts.id', $posts->pluck('id'))->pluck('posts.id')->flip();
        $stories = $user->stories()->active()->withCount('views')->latest()->get()
            ->load('user')
            ->filter(fn ($s) => $s->canBeViewedBy($me))->values();

        return view('people.show', [
            'person' => $user,
            'events' => $events,
            'listings' => $listings,
            'posts' => $posts,
            'likedIds' => $likedIds,
            'stories' => $stories,
            'isFollowing' => $me->isFollowing($user),
            'hasBlocked' => $me->hasBlocked($user),
            'mutual' => $me->following()->whereIn('followed_id', $user->followers()->pluck('users.id'))->count(),
        ]);
    }

    public function follow(User $user)
    {
        $me = auth()->user();
        abort_if($user->id === $me->id, 422);

        $was = $me->isFollowing($user);
        if ($was) {
            $me->following()->detach($user->id);
        } else {
            $me->following()->attach($user->id);
            $user->notify(new UniLifeNotification(
                'New follower', "{$me->name} started following you.",
                route('people.show', $user->username ?: $user->id), 'users'
            ));
        }

        return request()->expectsJson()
            ? response()->json(['ok' => true, 'active' => ! $was])
            : back();
    }

    public function block(User $user)
    {
        $me = auth()->user();
        if ($me->hasBlocked($user)) {
            $me->blockedUsers()->detach($user->id);
        } else {
            $me->blockedUsers()->attach($user->id);
            $me->following()->detach($user->id);
            $user->following()->detach($me->id);
        }

        return back();
    }
}
