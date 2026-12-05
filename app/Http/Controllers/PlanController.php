<?php

namespace App\Http\Controllers;

class PlanController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();

        return view('plans.index', [
            'goingEvents' => $user->goingEvents()->with('university')->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->get(),
            'savedEvents' => $user->savedEvents()->with('university')->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->get(),
            'myEvents' => $user->events()->with('university')->orderByDesc('starts_at')->limit(10)->get(),
            'pastEvents' => $user->goingEvents()->where('starts_at', '<', now()->subDay())->orderByDesc('starts_at')->limit(6)->get(),
            'studyGroups' => $user->studyGroups()->withCount('members')->get(),
            'playEvents' => $user->playEvents()->with('university')->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->limit(10)->get(),
            'savedListings' => $user->savedListings()->with('seller')->where('status', 'active')->get(),
        ]);
    }
}
