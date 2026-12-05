<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Listing;
use App\Models\Report;
use App\Models\University;
use App\Models\User;
use App\Models\Venue;
use App\Notifications\UniLifeNotification;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index()
    {
        return view('admin.index', [
            'stats' => [
                'users' => User::count(),
                'events' => Event::count(),
                'listings' => Listing::count(),
                'universities' => University::count(),
                'reports_open' => Report::where('status', 'open')->count(),
            ],
            'users' => User::with('university')->latest()->limit(20)->get(),
            'reports' => Report::with('reporter')->where('status', 'open')->latest()->get(),
            'perUniversity' => University::withCount('students')->orderByDesc('students_count')->limit(10)->get(),
            'events' => Event::with('organizer', 'university')->orderByDesc('starts_at')->limit(50)->get(),
            'venues' => Venue::with('university')->withCount('upcomingEvents')->orderByDesc('is_featured')->orderBy('name')->get(),
            'adminUniversities' => University::orderBy('name')->get(),
            'seedCovers' => $this->seedCoverPaths(),
        ]);
    }

    public function updateEvent(Request $request, Event $event)
    {
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'description' => 'nullable|string|max:5000',
            'venue' => 'nullable|string|max:160',
            'venue_id' => 'nullable|exists:venues,id',
            'is_editors_pick' => 'nullable|boolean',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
        ]);
        $data['is_editors_pick'] = $request->boolean('is_editors_pick');
        $event->update($data);

        return back()->with('status', 'Event updated.');
    }

    public function storeVenue(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:160',
            'location' => 'nullable|string|max:160',
            'description' => 'nullable|string|max:2000',
            'university_id' => 'nullable|exists:universities,id',
            'is_featured' => 'nullable|boolean',
        ]);
        $data['is_featured'] = $request->boolean('is_featured');
        Venue::create($data);

        return back()->with('status', 'Venue added.');
    }

    public function updateVenue(Request $request, Venue $venue)
    {
        $data = $request->validate([
            'name' => 'required|string|max:160',
            'location' => 'nullable|string|max:160',
            'description' => 'nullable|string|max:2000',
            'university_id' => 'nullable|exists:universities,id',
            'is_featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_active'] = $request->boolean('is_active');
        $venue->update($data);

        return back()->with('status', 'Venue updated.');
    }

    public function destroyVenue(Venue $venue)
    {
        $venue->delete();

        return back()->with('status', 'Venue removed.');
    }

    public function updateEventCover(Request $request, Event $event)
    {
        if ($request->filled('seed_cover')) {
            $request->validate(['seed_cover' => 'string']);
            abort_unless(in_array($request->seed_cover, $this->seedCoverPaths(), true), 422);
            $event->update(['cover_image' => $request->seed_cover]);
        } else {
            $request->validate(['cover_image' => 'required|image|max:5120']);
            $event->update(['cover_image' => $request->file('cover_image')->store('events', 'public')]);
        }

        return back()->with('status', 'Cover image updated.');
    }

    public function removeEventCover(Event $event)
    {
        $event->update(['cover_image' => null]);

        return back()->with('status', 'Cover image removed.');
    }

    public function destroyEvent(Event $event)
    {
        $event->delete();

        return back()->with('status', 'Event deleted.');
    }

    private function seedCoverPaths(): array
    {
        return collect(glob(public_path('images/events/*.jpg')))
            ->map(fn ($f) => 'images/events/'.basename($f))->sort()->values()->all();
    }

    public function suspend(User $user)
    {
        abort_if($user->role === 'admin', 422);
        $user->update(['profile_visibility' => 'private', 'is_verified' => false]);

        return back()->with('status', "{$user->name} suspended.");
    }

    public function resolve(Report $report)
    {
        $report->update(['status' => 'resolved']);

        return back();
    }

    public function storeUniversity(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:160',
            'short_name' => 'nullable|string|max:20',
            'county_id' => 'required|exists:counties,id',
        ]);
        University::create($data);

        return back()->with('status', 'University added.');
    }

    public function announce(Request $request)
    {
        $data = $request->validate(['message' => 'required|string|max:500']);
        foreach (User::where('role', '!=', 'admin')->lazy() as $user) {
            $user->notify(new UniLifeNotification('Announcement', $data['message'], null, 'megaphone'));
        }

        return back()->with('status', 'Announcement sent to all users.');
    }
}
