<?php

namespace App\Models;

use App\Support\GoogleCalendar;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    public const CATEGORIES = [
        'Sports & Games', 'Parties & Entertainment', 'Academic Events',
        'Career & Networking', 'Religious Activities', 'Clubs & Societies',
        'Trips & Adventures', 'Business & Innovation', 'Volunteer Activities',
        'Cultural Festivals',
    ];

    protected $fillable = [
        'user_id', 'university_id', 'title', 'description', 'category',
        'cover_image', 'gallery_images', 'cover_video', 'starts_at', 'ends_at', 'venue', 'venue_id', 'location',
        'max_participants', 'is_paid', 'price', 'eligibility', 'visibility', 'status',
        'is_editors_pick',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_paid' => 'boolean',
            'is_editors_pick' => 'boolean',
            'gallery_images' => 'array',
            'price' => 'decimal:2',
        ];
    }

    public function organizer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function university()
    {
        return $this->belongsTo(University::class);
    }

    public function venuePlace()
    {
        return $this->belongsTo(Venue::class, 'venue_id');
    }

    public function inPlay(User $user): bool
    {
        return \DB::table('event_user')
            ->where('event_id', $this->id)->where('user_id', $user->id)->where('type', 'play')
            ->exists();
    }

    // Upcoming Sat 00:00 → Mon 00:00 window used by "This weekend" rails
    public static function weekendRange(): array
    {
        $sat = now()->isWeekend()
            ? now()->startOfWeek(CarbonInterface::SATURDAY)->startOfDay()
            : now()->next(CarbonInterface::SATURDAY)->startOfDay();

        return [$sat, $sat->copy()->addDays(2)];
    }

    // Seed/demo covers live in public/images (committed); user uploads live in
    // the public storage disk. imageUrl() resolves either.
    public function imageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'images/')
            ? asset($path)
            : Storage::url($path);
    }

    public function hasEnded(): bool
    {
        return ($this->ends_at ?? $this->starts_at)?->isPast() ?? false;
    }

    public function displayStatus(): string
    {
        return $this->status === 'active' && $this->hasEnded() ? 'ended' : $this->status;
    }

    /**
     * Human time range that always carries the end date when it differs from
     * the start date, so overnight events don't read as "6 PM–10 AM".
     */
    public function timeRangeLabel(): string
    {
        if (! $this->ends_at) {
            return $this->starts_at->format('D, j M Y · g:i A');
        }
        if ($this->starts_at->isSameDay($this->ends_at)) {
            return $this->starts_at->format('D, j M Y · g:i A').'–'.$this->ends_at->format('g:i A');
        }

        return $this->starts_at->format('D, j M · g:i A').' – '.$this->ends_at->format('D, j M · g:i A');
    }

    public function coverUrl(): ?string
    {
        return $this->imageUrl($this->cover_image);
    }

    public function coverVideoUrl(): ?string
    {
        return $this->imageUrl($this->cover_video);
    }

    /**
     * Gallery paths with legacy single-cover events rendered as one-image galleries.
     *
     * @return array<int, string>
     */
    public function galleryImagePaths(): array
    {
        $gallery = array_values(array_filter($this->gallery_images ?: []));

        return $gallery ?: array_values(array_filter([$this->cover_image]));
    }

    /**
     * @return array<int, string>
     */
    public function galleryImageUrls(): array
    {
        return array_values(array_filter(array_map(
            fn (string $path) => $this->imageUrl($path),
            $this->galleryImagePaths()
        )));
    }

    public function calendarUrl(): string
    {
        $start = $this->starts_at;
        $end = $this->ends_at ?? $start->copy()->addHours(2);

        $details = trim(($this->description ?? '')."\n\nOrganized by {$this->organizer?->name}");
        $location = trim(($this->venue ?? '').($this->location ? ', '.$this->location : ''));

        return GoogleCalendar::url(
            $this->title,
            $start,
            $end,
            $details,
            $location,
        );
    }

    public function attendees()
    {
        return $this->belongsToMany(User::class, 'event_user')->wherePivot('type', 'going')->withTimestamps();
    }

    public function interested()
    {
        return $this->belongsToMany(User::class, 'event_user')->wherePivot('type', 'interested')->withTimestamps();
    }

    public function savers()
    {
        return $this->belongsToMany(User::class, 'event_user')->wherePivot('type', 'saved')->withTimestamps();
    }

    public function chatMessages()
    {
        // No implicit ordering here: callers order explicitly. An ascending
        // order on the relation silently won over ->latest('id'), which made
        // "latest message" lookups return the oldest message instead.
        return $this->hasMany(EventMessage::class);
    }

    // Chat is open to the organizer and anyone marked "going"
    public function invites()
    {
        return $this->hasMany(EventInvite::class);
    }

    public function invitees()
    {
        return $this->belongsToMany(User::class, 'event_invites')->withTimestamps();
    }

    /**
     * Invite-only events are visible to the organizer, invitees, and anyone
     * already participating (going/interested/saved — they may have joined
     * while the event was still public). Public events are open to all.
     */
    public function canAccess(User $user): bool
    {
        if (($this->visibility ?? 'public') !== 'invite') {
            return true;
        }
        if ($this->user_id === $user->id) {
            return true;
        }
        if ($this->invites()->where('user_id', $user->id)->exists()) {
            return true;
        }

        return \DB::table('event_user')->where('event_id', $this->id)->where('user_id', $user->id)->exists();
    }

    public function joinRequests()
    {
        return $this->hasMany(EventJoinRequest::class);
    }

    public function joinRequestFor(User $user): ?EventJoinRequest
    {
        return $this->joinRequests()->where('user_id', $user->id)->first();
    }

    public function canChat(User $user): bool
    {
        if ($this->user_id === $user->id) {
            return true;
        }

        return $this->attendees()->where('users.id', $user->id)->exists();
    }

    public function goingCount(): int
    {
        return $this->attendees()->count();
    }

    public function isFull(): bool
    {
        return $this->max_participants && $this->goingCount() >= $this->max_participants;
    }

    public function userStatus(User $user): ?string
    {
        $row = \DB::table('event_user')->where('event_id', $this->id)->where('user_id', $user->id)->pluck('type');

        return $row->contains('going') ? 'going' : ($row->contains('saved') ? 'saved' : ($row->contains('interested') ? 'interested' : null));
    }
}
