<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\University;
use App\Notifications\UniLifeNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            $monthDate = \Illuminate\Support\Carbon::create((int) $m[1], (int) $m[2], 1)->startOfMonth();
        }

        $query = Event::with(['organizer', 'university'])
            ->withCount('attendees')
            ->where('status', 'active')
            ->where('starts_at', '>=', now()->subDay());

        if ($scope === 'campus' && $user->university_id) {
            $query->where(function ($q) use ($user) {
                $q->where('university_id', $user->university_id)
                  ->orWhere('eligibility', 'all');
            });
        }
        if ($category) {
            $query->where('category', $category);
        }
        if ($search) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('venue', 'like', "%{$search}%"));
        }
        if ($monthDate) {
            $query->whereYear('starts_at', $monthDate->year)->whereMonth('starts_at', $monthDate->month);
        }

        $events = $query->orderBy('starts_at')->paginate(12)->withQueryString();

        $statuses = $events->getCollection()->mapWithKeys(fn ($e) => [$e->id => $e->userStatus($user)]);

        return view('events.index', [
            'events' => $events,
            'statuses' => $statuses,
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
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'description' => 'nullable|string|max:4000',
            'category' => 'required|string',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'venue' => 'required|string|max:160',
            'location' => 'nullable|string|max:160',
            'university_id' => 'required|exists:universities,id',
            'max_participants' => 'nullable|integer|min:1',
            'is_paid' => 'nullable|boolean',
            'price' => 'nullable|numeric|min:0|required_if:is_paid,1',
            'eligibility' => 'required|in:own_university,all',
            'cover_image' => 'nullable|image|max:5120',
        ]);

        $data['user_id'] = $request->user()->id;
        $data['is_paid'] = $request->boolean('is_paid');
        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('events', 'public');
        }

        $event = Event::create($data);
        DB::table('event_user')->insert(['event_id' => $event->id, 'user_id' => $event->user_id, 'type' => 'going', 'created_at' => now(), 'updated_at' => now()]);

        return redirect()->route('events.show', $event)->with('status', 'Event created!');
    }

    public function show(Event $event)
    {
        $event->load(['organizer.university', 'university'])->loadCount('attendees');
        $user = auth()->user();
        $going = $event->attendees()->with('university')->limit(12)->get();

        return view('events.show', [
            'event' => $event,
            'status' => $event->userStatus($user),
            'saved' => $event->savers()->where('users.id', $user->id)->exists(),
            'going' => $going,
            'isOrganizer' => $event->user_id === $user->id,
            'canChat' => $event->canChat($user),
            'chatMuted' => (bool) \DB::table('event_chat_state')
                ->where('event_id', $event->id)->where('user_id', $user->id)->value('muted'),
        ]);
    }

    public function edit(Event $event)
    {
        abort_unless($event->user_id === auth()->id() || auth()->user()->role === 'admin', 403);
        return view('events.edit', [
            'event' => $event,
            'categories' => Event::CATEGORIES,
            'universities' => University::orderBy('name')->get(),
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
            'location' => 'nullable|string|max:160',
            'university_id' => 'required|exists:universities,id',
            'max_participants' => 'nullable|integer|min:1',
            'is_paid' => 'nullable|boolean',
            'price' => 'nullable|numeric|min:0',
            'eligibility' => 'required|in:own_university,all',
            'cover_image' => 'nullable|image|max:5120',
        ]);

        $data['is_paid'] = $request->boolean('is_paid');
        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('events', 'public');
        }

        $event->update($data);

        foreach ($event->attendees()->where('users.id', '!=', $event->user_id)->get() as $attendee) {
            $attendee->notify(new UniLifeNotification(
                'Event updated', "{$event->title} details changed — check the latest info.",
                route('events.show', $event), 'calendar'
            ));
        }

        return redirect()->route('events.show', $event)->with('status', 'Event updated.');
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

    public function attendees(Event $event)
    {
        abort_unless($event->user_id === auth()->id() || auth()->user()->role === 'admin', 403);
        return view('events.attendees', ['event' => $event->load('attendees.university')]);
    }

    public function rsvp(Request $request, Event $event)
    {
        $request->validate(['type' => 'required|in:going,interested']);
        $user = $request->user();
        $type = $request->input('type');

        $exists = DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id, 'type' => $type])->exists();

        if ($exists) {
            DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id, 'type' => $type])->delete();
        } else {
            if ($type === 'going' && $event->isFull()) {
                return back()->with('error', 'This event is full.');
            }
            DB::table('event_user')->updateOrInsert(
                ['event_id' => $event->id, 'user_id' => $user->id, 'type' => $type],
                ['created_at' => now(), 'updated_at' => now()]
            );
            if ($type === 'going' && $event->user_id !== $user->id) {
                $event->organizer->notify(new UniLifeNotification(
                    'New RSVP', "{$user->name} is going to {$event->title}.",
                    route('events.attendees', $event), 'users'
                ));
            }
        }

        return back();
    }

    public function save(Event $event)
    {
        $user = auth()->user();
        $exists = DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'saved'])->exists();
        $exists
            ? DB::table('event_user')->where(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'saved'])->delete()
            : DB::table('event_user')->insert(['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'saved', 'created_at' => now(), 'updated_at' => now()]);
        return back();
    }
}
