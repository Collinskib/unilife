<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudyAnswer extends Model
{
    protected $fillable = ['study_question_id', 'user_id', 'body'];

    public function question() { return $this->belongsTo(StudyQuestion::class); }
    public function author() { return $this->belongsTo(User::class, 'user_id'); }
}
