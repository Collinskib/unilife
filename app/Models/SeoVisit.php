<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoVisit extends Model
{
    protected $fillable = [
        'session_hash', 'landing_path', 'pageviews', 'last_path', 'content_type', 'university_id', 'channel',
        'search_engine', 'referrer_host', 'utm_source', 'utm_medium', 'utm_campaign',
        'converted_user_id', 'converted_at',
    ];

    protected function casts(): array
    {
        return [
            'converted_at' => 'datetime',
        ];
    }

    public function university()
    {
        return $this->belongsTo(University::class);
    }

    public function convertedUser()
    {
        return $this->belongsTo(User::class, 'converted_user_id');
    }

    public static function markConverted(?int $visitId, User $user): void
    {
        if (! $visitId) {
            return;
        }

        static::whereKey($visitId)->whereNull('converted_user_id')->update([
            'converted_user_id' => $user->id,
            'converted_at' => now(),
        ]);
    }
}
