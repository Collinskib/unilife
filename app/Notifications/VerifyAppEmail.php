<?php

namespace App\Notifications;

use App\Mail\PlainTextMail;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\URL;

class VerifyAppEmail extends VerifyEmail
{
    /**
     * Route used to build the signed link: api.email.verify for the mobile
     * app, verification.verify for the web flow.
     */
    public function __construct(protected string $route = 'api.email.verify')
    {
    }

    public function toMail($notifiable): Mailable
    {
        $url = $this->verificationUrl($notifiable);

        return (new PlainTextMail(
            'Verify your UniLife email',
            "Karibu {$notifiable->name}!\n\nTap to verify your UniLife email address:\n\n{$url}\n\nCan't find this email? Check your spam or junk folder.\n\nIf you didn't create an account, ignore this email."
        ))->to($notifiable->getEmailForVerification());
    }

    protected function verificationUrl($notifiable)
    {
        $params = $this->route === 'verification.verify'
            ? ['id' => $notifiable->getKey(), 'hash' => sha1($notifiable->getEmailForVerification())]
            : ['user' => $notifiable->getKey(), 'hash' => sha1($notifiable->getEmailForVerification())];

        return URL::temporarySignedRoute(
            $this->route,
            now()->addMinutes(config('auth.verification.expire', 60)),
            $params
        );
    }
}
