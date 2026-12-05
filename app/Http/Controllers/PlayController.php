<?php

namespace App\Http\Controllers;

class PlayController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $events = $user->playEvents()
            ->with(['organizer', 'university', 'venuePlace'])->withCount('attendees')
            ->where('starts_at', '>=', now()->subDay())
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn ($e) => $e->starts_at->format('l, j M Y'));

        return view('play.index', ['days' => $events]);
    }
}
