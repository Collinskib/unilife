<?php

namespace App\Http\Controllers;

use App\Models\Venue;

class VenueController extends Controller
{
    public function index()
    {
        $venues = Venue::active()
            ->withCount('upcomingEvents')
            ->with('university')
            ->orderByDesc('is_featured')
            ->orderByDesc('upcoming_events_count')
            ->orderBy('name')
            ->get();

        return view('venues.index', [
            'featured' => $venues->where('is_featured', true)->values(),
            'venues' => $venues->where('is_featured', false)->values(),
        ]);
    }

    public function show(Venue $venue)
    {
        abort_unless($venue->is_active, 404);

        $events = $venue->upcomingEvents()
            ->with(['organizer', 'university'])->withCount('attendees')
            ->limit(30)->get();

        $statuses = $events->mapWithKeys(fn ($e) => [$e->id => $e->userStatus(auth()->user())]);
        $playIds = $events->filter(fn ($e) => $e->inPlay(auth()->user()))->keys();

        return view('venues.show', [
            'venue' => $venue->load('university'),
            'events' => $events,
            'statuses' => $statuses,
            'playIds' => $playIds,
        ]);
    }
}
