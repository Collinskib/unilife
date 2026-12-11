<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WelcomeController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('events.index');
        }

        $events = Event::with('university')
            ->withCount('attendees')
            ->where('status', 'active')
            ->where('starts_at', '>=', now()->subDay())
            ->orderBy('starts_at')
            ->limit(6)
            ->get();

        return view('welcome', [
            'landingEvents' => $events,
        ]);
    }
}
