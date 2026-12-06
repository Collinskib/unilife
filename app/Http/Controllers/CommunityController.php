<?php

namespace App\Http\Controllers;

use App\Models\University;

class CommunityController extends Controller
{
    public function __invoke(University $university)
    {
        $university->load('county')->loadCount(['students', 'events', 'listings', 'studyGroups']);

        return view('communities.show', [
            'university' => $university,
            'students' => $university->students()->where('profile_visibility', '!=', 'private')->limit(12)->get(),
            'events' => $university->events()->where('status', 'active')->where('starts_at', '>=', now())->orderBy('starts_at')->limit(6)->get(),
            'groups' => $university->studyGroups()->where('is_public', true)->withCount('members')->limit(6)->get(),
            'listings' => $university->listings()->where('status', 'active')->latest()->limit(6)->get(),
        ]);
    }
}
