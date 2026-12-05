<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class StudyGroup extends Model
{
    protected $fillable = ['name', 'description', 'cover_image', 'course', 'subject', 'university_id', 'is_public', 'created_by'];

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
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
}
