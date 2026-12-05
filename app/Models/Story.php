<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Story extends Model
{
    public const TTL_HOURS = 24;

    public const PRIVACY_EVERYONE = 'everyone';

    public const PRIVACY_FOLLOWERS = 'followers';

    protected $fillable = ['user_id', 'media', 'media_type'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function views()
    {
        return $this->hasMany(StoryView::class);
    }

    public function viewers()
    {
        return $this->belongsToMany(User::class, 'story_views')
            ->withPivot('viewed_at')
            ->orderByDesc('story_views.viewed_at');
    }

    public function scopeActive($query)
    {
        return $query->where('created_at', '>=', now()->subHours(self::TTL_HOURS));
    }

    /**
     * Active stories from me + people I follow, privacy-filtered — the
     * WhatsApp/FB "status rail" feed. Latest first, capped for the rail.
     */
    public static function feedFor(User $user)
    {
        $ids = $user->following()->pluck('followed_id')->push($user->id);

        return static::active()->with('user')->withCount('views')
            ->whereIn('user_id', $ids)->latest()->limit(40)->get()
            ->filter(fn ($s) => $s->canBeViewedBy($user))->values();
    }

    public function canBeViewedBy(User $viewer): bool
    {
        if ($viewer->id === $this->user_id || $viewer->role === 'admin') {
            return true;
        }
        $privacy = $this->user?->story_privacy ?? Story::PRIVACY_EVERYONE;
        if ($privacy === Story::PRIVACY_FOLLOWERS) {
            return $viewer->isFollowing($this->user);
        }

        return true;
    }

    public function mediaUrl(): string
    {
        return str_starts_with($this->media, 'images/')
            ? asset($this->media)
            : Storage::url($this->media);
    }
}
