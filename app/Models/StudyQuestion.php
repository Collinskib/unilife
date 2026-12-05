<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudyQuestion extends Model
{
    protected $fillable = ['user_id', 'title', 'body', 'course', 'subject', 'like_count', 'closed_at'];

    protected function casts(): array
    {
        return ['closed_at' => 'datetime'];
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function answers()
    {
        return $this->hasMany(StudyAnswer::class)->orderByDesc('upvote_count')->orderBy('created_at');
    }

    public function likes()
    {
        return $this->belongsToMany(User::class, 'study_question_likes')->withTimestamps();
    }

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }
}
