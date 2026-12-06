<?php

namespace App\Models;

use App\Mail\PlainTextMail;
use App\Notifications\VerifyAppEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'username', 'email', 'phone', 'password', 'google_id', 'apple_id', 'email_verified_at',
        'university_id', 'campus_id', 'county_id', 'course', 'year_of_study',
        'gender', 'bio', 'fun_fact', 'interests', 'avatar', 'cover_photo',
        'role', 'is_verified', 'profile_visibility', 'story_privacy',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function university()
    {
        return $this->belongsTo(University::class);
    }

    public function campus()
    {
        return $this->belongsTo(Campus::class);
    }

    public function county()
    {
        return $this->belongsTo(County::class);
    }

    public function following()
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'followed_id')->withTimestamps();
    }

    public function followers()
    {
        return $this->belongsToMany(User::class, 'follows', 'followed_id', 'follower_id')->withTimestamps();
    }

    public function isFollowing(User $user): bool
    {
        return $this->following()->where('followed_id', $user->id)->exists();
    }

    public function blockedUsers()
    {
        return $this->belongsToMany(User::class, 'blocks', 'blocker_id', 'blocked_id')->withTimestamps();
    }

    public function hasBlocked(User $user): bool
    {
        return $this->blockedUsers()->where('blocked_id', $user->id)->exists();
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    public function goingEvents()
    {
        return $this->belongsToMany(Event::class, 'event_user')->wherePivot('type', 'going')->withTimestamps();
    }

    public function savedEvents()
    {
        return $this->belongsToMany(Event::class, 'event_user')->wherePivot('type', 'saved')->withTimestamps();
    }

    public function interestedEvents()
    {
        return $this->belongsToMany(Event::class, 'event_user')->wherePivot('type', 'interested')->withTimestamps();
    }

    public function playEvents()
    {
        return $this->belongsToMany(Event::class, 'event_user')->wherePivot('type', 'play')->withTimestamps();
    }

    public function listings()
    {
        return $this->hasMany(Listing::class);
    }

    public function savedListings()
    {
        return $this->belongsToMany(Listing::class, 'listing_saves')->withTimestamps();
    }

    public function conversations()
    {
        return $this->belongsToMany(Conversation::class, 'conversation_user')
            ->withPivot('last_read_at', 'muted')->withTimestamps();
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function posts()
    {
        return $this->hasMany(Post::class)->latest();
    }

    public function stories()
    {
        return $this->hasMany(Story::class)->latest();
    }

    public function likedPosts()
    {
        return $this->belongsToMany(Post::class, 'post_likes')->withTimestamps();
    }

    public function pushTokens()
    {
        return $this->hasMany(PushToken::class);
    }

    public function studyGroups()
    {
        return $this->belongsToMany(StudyGroup::class, 'study_group_user')
            ->withPivot('role')->withTimestamps();
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
    }

    /**
     * Auth mails must never break registration/reset — a mail transport or
     * rendering failure is reported, not thrown into the user flow.
     */
    public function sendEmailVerificationNotification()
    {
        try {
            $this->notify(new VerifyAppEmail('verification.verify'));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function sendPasswordResetNotification($token)
    {
        try {
            Mail::to($this->email)->send(new PlainTextMail(
                'Reset your UniLife password',
                "Someone requested a password reset for your UniLife account.\n\nReset it here (link expires in 60 minutes):\n\n"
                .route('password.reset', ['token' => $token, 'email' => $this->email])
                ."\n\nIf it wasn't you, ignore this email."
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->where('username', $value)->orWhere('id', $value)->firstOrFail();
    }
}
