<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListingReview extends Model
{
    protected $fillable = [
        'listing_id', 'user_id', 'rating', 'body',
        'seller_reply', 'seller_reply_at',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'seller_reply_at' => 'datetime',
        ];
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
