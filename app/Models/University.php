<?php

namespace App\Models;

use App\Support\UniversitySlugs;
use Illuminate\Database\Eloquent\Model;

class University extends Model
{
    protected $fillable = ['name', 'short_name', 'slug', 'county_id', 'type'];

    protected static function booted(): void
    {
        static::creating(function (University $university) {
            if ($university->slug) {
                return;
            }

            $base = UniversitySlugs::base($university->name, $university->short_name);
            $slug = $base;
            $i = 2;
            while (static::where('slug', $slug)->exists()) {
                $slug = $base.'-'.$i++;
            }
            $university->slug = $slug;
        });
    }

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
