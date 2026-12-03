<?php

namespace App\Http\Controllers;

use App\Mail\PlainTextMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class DeleteAccountController extends Controller
{
    public function create(): View
    {
        return view('delete-account');
    }

    // Step 1 — look up the account and email a signed deletion link. The link
    // proves mailbox ownership, so nobody can delete an account they don't own.
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $data['email'])->first();

        // Always show the same message whether or not the email exists, so the
        // form can't be used to enumerate accounts.
        if ($user) {
            $url = URL::temporarySignedRoute('account.delete.confirm', now()->addDay(), ['user' => $user->id]);
            Mail::to($user->email)->send(new PlainTextMail(
                'Delete your UniLife account',
                "Hi {$user->name},\n\n"
                ."We received a request to delete your UniLife account.\n\n"
                ."Confirm the deletion here (link expires in 24 hours):\n{$url}\n\n"
                ."If you didn't request this, you can ignore this email — your account stays active.\n\n"
                ."— UniLife"
            ));
        }

        return back()->with('status', 'If an account exists for that email, a deletion link is on its way. Check your inbox (and spam folder).');
    }

    // Step 2 — the signed link actually deletes the account.
    public function confirm(User $user): View
    {
        $user->pushTokens()->delete();
        $user->delete();

        return view('account-deleted');
    }
}
