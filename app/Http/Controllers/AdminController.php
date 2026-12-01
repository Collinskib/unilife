<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Listing;
use App\Models\Report;
use App\Models\University;
use App\Models\User;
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
        ]);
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
