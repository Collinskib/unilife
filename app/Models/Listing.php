<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Listing extends Model
{
    public const CATEGORIES = [
        'Electronics', 'Books', 'Fashion', 'Accommodation', 'Furniture',
        'Student services', 'Food', 'Other',
    ];

    protected $fillable = [
        'user_id', 'university_id', 'title', 'description', 'price',
        'negotiable', 'category', 'condition', 'pickup_location', 'status', 'images',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'negotiable' => 'boolean',
            'images' => 'array',
        ];
    }

    public function seller() { return $this->belongsTo(User::class, 'user_id'); }
    public function university() { return $this->belongsTo(University::class); }

    public function savers()
    {
        return $this->belongsToMany(User::class, 'listing_saves')->withTimestamps();
    }

    public function firstImage(): ?string
    {
        return $this->images[0] ?? null;
    }
}
