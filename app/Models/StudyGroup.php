<?php

namespace App\Models;

use App\Support\GoogleCalendar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class StudyGroup extends Model
{
    protected $fillable = ['name', 'description', 'cover_image', 'course', 'subject', 'university_id', 'is_public', 'next_meeting_at', 'created_by'];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'next_meeting_at' => 'datetime',
        ];
    }

    public function university()
    {
        return $this->belongsTo(University::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'study_group_user')->withPivot('role')->withTimestamps();
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image ? Storage::url($this->cover_image) : null;
    }

    public function calendarUrl(): ?string
    {
        if (! $this->next_meeting_at) {
            return null;
        }

        $start = $this->next_meeting_at;
        $end = $start->copy()->addHour();

        $details = trim(($this->description ?? '')."\n\nStudy group: {$this->name}");
        $location = $this->university?->name;

        return GoogleCalendar::url(
            "Study Group: {$this->name}",
            $start,
            $end,
            $details,
            $location,
        );
    }
}
