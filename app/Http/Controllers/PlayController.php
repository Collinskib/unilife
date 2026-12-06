<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlayController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $events = $user->playEvents()
            ->with(['organizer', 'university', 'venuePlace'])->withCount('attendees')
            ->where('starts_at', '>=', now()->subDay())
            ->orderByRaw('DATE(starts_at)')
            ->orderByRaw('COALESCE(event_user.sort_order, 999999999)')
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn ($e) => $e->starts_at->format('l, j M Y'));

        return view('play.index', ['days' => $events]);
    }

    public function reorder(Request $request)
    {
        $data = $request->validate([
            'day' => ['required', 'string', 'max:40'],
            'ids' => ['required', 'array', 'min:1', 'max:50'],
            'ids.*' => ['integer'],
        ]);

        $user = $request->user();
        $playIds = $user->playEvents()->pluck('events.id')->all();

        foreach ($data['ids'] as $i => $id) {
            if (! in_array($id, $playIds, true)) {
                continue;
            }
            DB::table('event_user')
                ->where(['event_id' => $id, 'user_id' => $user->id, 'type' => 'play'])
                ->update(['sort_order' => $i]);
        }

        return response()->json(['ok' => true]);
    }
}
