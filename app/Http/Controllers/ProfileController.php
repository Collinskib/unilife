<?php

namespace App\Http\Controllers;

use App\Models\County;
use App\Models\University;
use App\Support\ImageUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'universities' => University::with('campuses')->orderBy('name')->get(),
            'counties' => County::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|alpha_dash|min:3|max:30|unique:users,username,'.$request->user()->id,
            'email' => 'required|string|lowercase|email|max:255|unique:users,email,'.$request->user()->id,
            'phone' => 'nullable|string|max:20',
            'university_id' => 'required|exists:universities,id',
            'campus_id' => 'nullable|exists:campuses,id',
            'county_id' => 'required|exists:counties,id',
            'course' => 'required|string|max:120',
            'year_of_study' => 'required|integer|min:1|max:7',
            'gender' => 'nullable|string|max:30',
            'bio' => 'nullable|string|max:500',
            'fun_fact' => 'nullable|string|max:160',
            'interests' => 'nullable|string|max:300',
            'profile_visibility' => 'required|in:public,university,private',
        ]);

        $user = $request->user();
        $user->fill($data);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,heic,heif|max:5120',
            'cover_photo' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,heic,heif|max:8192',
        ]);
        $user = $request->user();
        if ($request->hasFile('avatar')) {
            $user->avatar = ImageUploads::normalizeAndCompress($request->file('avatar'), 800)->store('avatars', 'public');
        }
        if ($request->hasFile('cover_photo')) {
            $user->cover_photo = ImageUploads::normalizeAndCompress($request->file('cover_photo'))->store('covers', 'public');
        }
        $user->save();

        return back()->with('status', 'photo-updated');
    }

    public function destroy(Request $request): RedirectResponse
    {
        // Password users confirm with their password; OAuth-only users have
        // none, so they confirm by typing their account email instead.
        if ($request->user()->password) {
            $request->validateWithBag('userDeletion', [
                'password' => ['required', 'current_password'],
            ]);
        } else {
            $request->validateWithBag('userDeletion', [
                'confirm_email' => ['required', Rule::in([$request->user()->email])],
            ]);
        }

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
