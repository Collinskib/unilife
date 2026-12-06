<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class University extends Model
{
    protected $fillable = ['name', 'short_name', 'county_id', 'type'];

    public function county()
    {
        return $this->belongsTo(County::class);
    }

    public function campuses()
    {
        return $this->hasMany(Campus::class);
    }

    public function students()
    {
        return $this->hasMany(User::class);
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    public function listings()
    {
        return $this->hasMany(Listing::class);
    }

    public function studyGroups()
    {
        return $this->hasMany(StudyGroup::class);
    }

    public function displayName(): string
    {
        return $this->short_name ?: $this->name;
    }
}
