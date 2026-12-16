<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchSuggestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['events' => [], 'people' => [], 'listings' => []]);
        }

        $like = '%'.$q.'%';

        $events = Event::with('university')
            ->where('status', 'active')
            ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('venue', 'like', $like))
            ->orderBy('starts_at')->limit(5)->get()
            ->map(fn ($e) => [
                'name' => $e->title,
                'sub' => $e->starts_at->format('D, j M · g:i A').' · '.$e->venue,
                'url' => route('events.show', $e),
            ]);

        $people = User::where('profile_visibility', '!=', 'private')
            ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('username', 'like', $like))
            ->orderBy('name')->limit(5)->get()
            ->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'sub' => trim(($u->course ?? '').($u->university ? ' · '.$u->university->displayName() : ''), ' ·'),
                'url' => route('people.show', $u->username ?: $u->id),
            ]);

        $listings = Listing::where('status', 'active')
            ->where('title', 'like', $like)
            ->latest()->limit(5)->get()
            ->map(fn ($l) => [
                'name' => $l->title,
                'sub' => 'KSh '.number_format($l->price).($l->type !== 'product' ? ' · '.$l->type : ''),
                'url' => route('listings.show', $l),
            ]);

        return response()->json([
            'events' => $events,
            'people' => $people,
            'listings' => $listings,
        ]);
    }
}
