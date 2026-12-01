<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudyQuestion extends Model
{
    protected $fillable = ['user_id', 'title', 'body', 'course', 'subject'];

    public function author() { return $this->belongsTo(User::class, 'user_id'); }
    public function answers() { return $this->hasMany(StudyAnswer::class)->orderBy('created_at'); }
}
