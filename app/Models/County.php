<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class County extends Model
{
    protected $fillable = ['name', 'code'];

    public function universities()
    {
        return $this->hasMany(University::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
