<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'reportable_type' => 'required|in:user,event,listing,study_question,message,event_message',
            'reportable_id' => 'required|integer',
            'reason' => 'required|string|max:120',
            'details' => 'nullable|string|max:2000',
        ]);

        $map = [
            'user' => \App\Models\User::class,
            'event' => \App\Models\Event::class,
            'listing' => \App\Models\Listing::class,
            'study_question' => \App\Models\StudyQuestion::class,
            'message' => \App\Models\Message::class,
            'event_message' => \App\Models\EventMessage::class,
        ];

        Report::create([
            'reporter_id' => $request->user()->id,
            'reportable_type' => $map[$data['reportable_type']],
            'reportable_id' => $data['reportable_id'],
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
        ]);

        return back()->with('status', 'Report submitted. Our team will review it.');
    }
}
