<?php

use App\Models\Listing;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Attach the committed sample images (public/images/listings) to the demo
     * marketplace listings that have no photos yet. Runs on deploy via
     * `artisan migrate --force`; safe to re-run.
     */
    public function up(): void
    {
        $map = [
            'Used textbooks — Economics set' => 'books.jpg',
            'Desk lamp' => 'lamp.jpg',
            'Scientific calculator fx-991' => 'calculator.jpg',
            'Handmade beaded handbags' => 'handbag.jpg',
            'Samosa Tuesdays' => 'food.jpg',
            'Hair braiding & styling' => 'beauty.jpg',
            'Roommate wanted — 2BR Kileleshwa' => 'accommodation.jpg',
            'HP laptop i5 8GB/256GB' => 'laptop.jpg',
        ];

        foreach ($map as $title => $file) {
            $src = public_path("images/listings/{$file}");
            if (! is_file($src)) {
                continue;
            }

            $listing = Listing::where('title', $title)->first();
            if (! $listing || ($listing->images && count($listing->images) > 0)) {
                continue;
            }

            $dest = 'listings/seed-'.pathinfo($file, PATHINFO_FILENAME).'.jpg';
            Storage::disk('public')->put($dest, file_get_contents($src));
            $listing->update(['images' => [$dest]]);
        }
    }

    public function down(): void
    {
        // Sample images are additive demo content; leave them in place.
    }
};
