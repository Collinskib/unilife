<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\County;
use App\Models\SeoVisit;
use App\Models\University;
use App\Models\User;
use App\Support\ImageUploads;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'universities' => University::with('campuses')->orderBy('name')->get(),
            'counties' => County::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'alpha_dash', 'min:3', 'max:30', 'unique:'.User::class],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['nullable', 'string', 'max:20'],
            'university_id' => ['required', 'exists:universities,id'],
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'county_id' => ['required', 'exists:counties,id'],
            'course' => ['required', 'string', 'max:120'],
            'year_of_study' => ['required', 'integer', 'min:1', 'max:7'],
            'gender' => ['nullable', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:500'],
            'avatar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,heic,heif', 'max:5120'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'terms' => ['accepted'],
            'age_confirmation' => ['accepted'],
        ]);

        $username = $request->username ?: $this->generateUsername($request->name, $request->email);

        $user = User::create([
            'name' => $request->name,
            'username' => $username,
            'email' => $request->email,
            'phone' => $request->phone,
            'university_id' => $request->university_id,
            'campus_id' => $request->campus_id,
            'county_id' => $request->county_id,
            'course' => $request->course,
            'year_of_study' => $request->year_of_study,
            'gender' => $request->gender ?: 'prefer not to say',
            'bio' => $request->bio,
            'password' => Hash::make($request->password),
        ]);

        if ($request->hasFile('avatar')) {
            $user->avatar = ImageUploads::normalizeAndCompress($request->file('avatar'), 800)->store('avatars', 'public');
            $user->save();
        }

        event(new Registered($user));

        Auth::login($user, remember: true);
        SeoVisit::markConverted($request->session()->pull('seo_visit_id'), $user);
        $request->session()->flash('seo_signup', true);
        $request->session()->flash('seo_signup_method', 'email');

        return redirect(route('events.index', absolute: false));
    }

    private function generateUsername(string $name, string $email): string
    {
        $base = Str::slug($name) ?: Str::before($email, '@');
        $base = substr(preg_replace('/[^a-z0-9]/', '', strtolower($base)) ?: 'student', 0, 20);
        $username = $base;
        $i = 1;
        while (User::where('username', $username)->exists()) {
            $username = $base.$i++;
        }

        return $username;
    }
}
