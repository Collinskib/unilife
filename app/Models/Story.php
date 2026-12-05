<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Story extends Model
{
    public const TTL_HOURS = 24;

    protected $fillable = ['user_id', 'media', 'media_type'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive($query)
    {
        return $query->where('created_at', '>=', now()->subHours(self::TTL_HOURS));
    }

    public function mediaUrl(): string
    {
        return str_starts_with($this->media, 'images/')
            ? asset($this->media)
            : Storage::url($this->media);
    }
}
