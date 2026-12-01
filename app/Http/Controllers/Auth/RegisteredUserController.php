<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\County;
use App\Models\University;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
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
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:30', 'unique:'.User::class],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['nullable', 'string', 'max:20'],
            'university_id' => ['required', 'exists:universities,id'],
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'county_id' => ['required', 'exists:counties,id'],
            'course' => ['required', 'string', 'max:120'],
            'year_of_study' => ['required', 'integer', 'min:1', 'max:7'],
            'gender' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'terms' => ['accepted'],
        ]);

        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'phone' => $request->phone,
            'university_id' => $request->university_id,
            'campus_id' => $request->campus_id,
            'county_id' => $request->county_id,
            'course' => $request->course,
            'year_of_study' => $request->year_of_study,
            'gender' => $request->gender ?: 'prefer not to say',
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('events.index', absolute: false));
    }
}
