<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventMessage;
use App\Models\Listing;
use App\Models\Message;
use App\Models\Report;
use App\Models\StudyQuestion;
use App\Models\User;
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
            'user' => User::class,
            'event' => Event::class,
            'listing' => Listing::class,
            'study_question' => StudyQuestion::class,
            'message' => Message::class,
            'event_message' => EventMessage::class,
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
