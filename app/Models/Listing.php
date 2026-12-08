<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Listing extends Model
{
    public const TYPES = [
        'product' => 'Marketplace',
        'service' => 'Services',
        'housing' => 'Housing',
    ];

    public const CATEGORIES = [
        'Electronics', 'Books', 'Fashion', 'Accommodation', 'Furniture',
        'Student services', 'Food', 'Other',
    ];

    public const SERVICE_CATEGORIES = [
        'Tutoring & Lessons', 'Cleaning', 'Laundry', 'Hair & Beauty',
        'Repairs & Maintenance', 'Design & Tech', 'Moving & Delivery', 'Other services',
    ];

    public const HOUSING_CATEGORIES = [
        'Single room', 'Bed-sitter', 'One bedroom', 'Two bedroom',
        'Shared room', 'Hostel bed space', 'Whole house / apartment',
    ];

    public const PRICE_UNITS = [
        'fixed' => '', 'hour' => '/hr', 'session' => '/session',
        'month' => '/mo', 'week' => '/wk', 'semester' => '/sem',
    ];

    public const SERVICE_PRICE_UNITS = ['fixed', 'hour', 'session'];

    public const HOUSING_PRICE_UNITS = ['month', 'week', 'semester', 'fixed'];

    protected $fillable = [
        'user_id', 'type', 'university_id', 'title', 'description', 'price',
        'price_unit', 'negotiable', 'category', 'condition', 'pickup_location', 'status', 'images',
        'cover_video',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'negotiable' => 'boolean',
            'images' => 'array',
        ];
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function university()
    {
        return $this->belongsTo(University::class);
    }

    public function savers()
    {
        return $this->belongsToMany(User::class, 'listing_saves')->withTimestamps();
    }

    public function reviews()
    {
        return $this->hasMany(ListingReview::class);
    }

    public function firstImage(): ?string
    {
        return $this->images[0] ?? null;
    }

    /**
     * @return array<int, string>
     */
    public function imageUrls(): array
    {
        return array_values(array_filter(array_map(
            fn (string $path) => $this->imageUrl($path),
            $this->images ?: []
        )));
    }

    // Seed/demo images live in public/images (committed); user uploads live in
    // the public storage disk. imageUrl() resolves either.
    public function imageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'images/')
            ? asset($path)
            : Storage::url($path);
    }

    public function coverVideoUrl(): ?string
    {
        return $this->imageUrl($this->cover_video);
    }

    public function categoriesForType(): array
    {
        return match ($this->type) {
            'service' => self::SERVICE_CATEGORIES,
            'housing' => self::HOUSING_CATEGORIES,
            default => self::CATEGORIES,
        };
    }

    public function priceSuffix(): string
    {
        return self::PRICE_UNITS[$this->price_unit] ?? '';
    }
}
