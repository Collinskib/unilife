<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\County;
use App\Models\University;
use App\Support\ImageUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    /**
     * Guided finish-your-profile wizard for OAuth sign-ups (and anyone whose
     * profile is missing the details registration would have collected).
     */
    public function create(Request $request): View|RedirectResponse
    {
        if ($this->profileComplete($request)) {
            return redirect()->route('events.index');
        }

        return view('auth.onboarding', [
            'user' => $request->user(),
            'universities' => University::with('campuses')->orderBy('name')->get(),
            'counties' => County::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:30', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'university_id' => ['required', 'exists:universities,id'],
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'county_id' => ['required', 'exists:counties,id'],
            'course' => ['required', 'string', 'max:120'],
            'year_of_study' => ['required', 'integer', 'min:1', 'max:7'],
            'gender' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,heic,heif', 'max:5120'],
        ]);

        $user->fill($data);
        $user->gender = $user->gender ?: 'prefer not to say';
        if ($request->hasFile('avatar')) {
            $user->avatar = ImageUploads::normalize($request->file('avatar'))->store('avatars', 'public');
        }
        $user->save();

        $next = $request->session()->pull('oauth_next', route('events.index', absolute: false));

        return redirect($next)->with('status', 'Karibu! Your profile is all set 🎓');
    }

    private function profileComplete(Request $request): bool
    {
        $user = $request->user();

        return $user->university_id && $user->county_id && $user->course;
    }
}
