<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudyAnswer extends Model
{
    protected $fillable = ['study_question_id', 'user_id', 'body', 'upvote_count'];

    public function question()
    {
        return $this->belongsTo(StudyQuestion::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function votes()
    {
        return $this->belongsToMany(User::class, 'study_answer_votes')->withPivot('direction')->withTimestamps();
    }
}
