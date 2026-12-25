<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Listing;
use App\Models\StudyGroup;
use App\Models\StudyQuestion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $results = [
            'events' => collect(),
            'people' => collect(),
            'listings' => collect(),
            'groups' => collect(),
            'questions' => collect(),
        ];

        if (mb_strlen($q) >= 2) {
            $like = '%'.$q.'%';

            $results['events'] = Event::with('university')
                ->where('status', 'active')
                ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('venue', 'like', $like)->orWhere('description', 'like', $like))
                ->orderBy('starts_at')->limit(12)->get();

            $results['people'] = User::with('university')
                ->where('profile_visibility', '!=', 'private')
                ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('username', 'like', $like)->orWhere('course', 'like', $like))
                ->orderBy('name')->limit(12)->get();

            $results['listings'] = Listing::with(['university', 'seller'])
                ->where('status', 'active')
                ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('description', 'like', $like))
                ->latest()->limit(12)->get();

            $results['groups'] = StudyGroup::with('university')
                ->withCount('members')
                ->where('is_public', true)
                ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('description', 'like', $like)->orWhere('course', 'like', $like)->orWhere('subject', 'like', $like))
                ->orderByDesc('members_count')->limit(12)->get();

            $results['questions'] = StudyQuestion::with('author')
                ->withCount('answers')
                ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('body', 'like', $like))
                ->latest()->limit(12)->get();
        }

        return view('search.results', [
            'q' => $q,
            'events' => $results['events'],
            'people' => $results['people'],
            'listings' => $results['listings'],
            'groups' => $results['groups'],
            'questions' => $results['questions'],
        ]);
    }
}
