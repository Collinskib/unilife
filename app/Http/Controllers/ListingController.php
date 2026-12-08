<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\ListingReview;
use App\Models\University;
use App\Support\CoverVideos;
use App\Support\GalleryImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ListingController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $type = $request->query('type', 'product');
        if (! isset(Listing::TYPES[$type])) {
            $type = 'product';
        }
        $search = $request->query('q');
        $category = $request->query('category');
        $universityId = $request->query('university_id');
        $maxPrice = $request->query('max_price');
        $scope = $request->query('scope', 'all');

        $query = Listing::with(['seller', 'university'])->where('status', 'active')->where('type', $type);
        if ($scope === 'campus' && $user->university_id) {
            $query->where('university_id', $user->university_id);
        }
        if ($search) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
        }
        if ($category) {
            $query->where('category', $category);
        }
        if ($universityId) {
            $query->where('university_id', $universityId);
        }
        if ($maxPrice) {
            $query->where('price', '<=', $maxPrice);
        }

        $listings = $query->latest()->paginate(12)->withQueryString();
        $listings->loadAvg('reviews', 'rating')->loadCount('reviews');
        $savedIds = $user->savedListings()->pluck('listings.id')->flip();

        return view('listings.index', [
            'listings' => $listings,
            'savedIds' => $savedIds,
            'categories' => $this->categoriesFor($type),
            'types' => Listing::TYPES,
            'type' => $type,
            'universities' => University::orderBy('name')->get(),
            'filters' => compact('search', 'category', 'universityId', 'maxPrice', 'scope'),
        ]);
    }

    public function create(Request $request)
    {
        $type = $request->query('type', 'product');
        if (! isset(Listing::TYPES[$type])) {
            $type = 'product';
        }

        return view('listings.create', [
            'type' => $type,
            'categories' => $this->categoriesFor($type),
            'priceUnits' => $this->priceUnitsFor($type),
            'types' => Listing::TYPES,
            'universities' => University::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $type = $request->input('type', 'product');
        if (! isset(Listing::TYPES[$type])) {
            $type = 'product';
        }
        $rules = [
            'title' => 'required|string|max:160',
            'description' => 'nullable|string|max:4000',
            'price' => 'required|numeric|min:0',
            'negotiable' => 'nullable|boolean',
            'category' => 'required|string',
            'condition' => $type === 'product' ? 'required|in:new,used' : 'nullable|in:new,used',
            'price_unit' => $type === 'product' ? 'nullable' : 'required|in:'.implode(',', $this->priceUnitsFor($type)),
            'pickup_location' => 'nullable|string|max:160',
            'university_id' => 'required|exists:universities,id',
            'images' => 'nullable|array|max:5',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'kept_images' => 'nullable|array',
            'kept_images.*' => 'string|max:255',
            'cover_key' => 'nullable|string|max:255',
        ] + CoverVideos::rules();
        $data = $request->validate($rules);
        unset($data['kept_images'], $data['cover_key'], $data['cover_video'], $data['cover_video_duration'], $data['remove_cover_video']);

        $data['type'] = $type;
        if ($type === 'product') {
            $data['condition'] = $data['condition'] ?? 'used';
            $data['price_unit'] = null;
        }

        $data['user_id'] = $request->user()->id;
        $data['negotiable'] = $request->boolean('negotiable');
        $data['images'] = GalleryImages::store($request, 'images', 'listings');
        $data['cover_video'] = CoverVideos::store($request, 'listings/covers');

        $listing = Listing::create($data);

        return redirect()->route('listings.show', $listing)->with('status', 'Listing published!');
    }

    public function show(Listing $listing)
    {
        $listing->load(['seller.university', 'university']);
        $user = auth()->user();

        $reviews = $listing->reviews()->with('reviewer')->latest()->get();
        $myReview = $user ? $reviews->firstWhere('user_id', $user->id) : null;

        return view('listings.show', [
            'listing' => $listing,
            'saved' => $user->savedListings()->where('listings.id', $listing->id)->exists(),
            'isOwner' => $listing->user_id === $user->id,
            'sellerListings' => $listing->seller->listings()->where('status', 'active')->where('id', '!=', $listing->id)->limit(4)->get(),
            'reviews' => $reviews,
            'myReview' => $myReview,
            'averageRating' => $reviews->avg('rating'),
        ]);
    }

    public function storeReview(Request $request, Listing $listing)
    {
        abort_if($listing->user_id === $request->user()->id, 403, 'You can\'t review your own listing.');

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'body' => 'nullable|string|max:1000',
        ]);

        ListingReview::updateOrCreate(
            ['listing_id' => $listing->id, 'user_id' => $request->user()->id],
            ['rating' => $data['rating'], 'body' => $data['body'] ?? null]
        );

        return back()->with('status', 'Review saved.');
    }

    public function destroyReview(Listing $listing, ListingReview $review)
    {
        abort_unless($review->listing_id === $listing->id, 404);
        abort_unless($review->user_id === auth()->id() || auth()->user()->role === 'admin', 403);
        $review->delete();

        return back()->with('status', 'Review deleted.');
    }

    public function replyReview(Request $request, Listing $listing, ListingReview $review)
    {
        abort_unless($review->listing_id === $listing->id, 404);
        abort_unless($listing->user_id === $request->user()->id || $request->user()->role === 'admin', 403);

        $data = $request->validate(['reply' => 'required|string|max:1000']);
        $review->update(['seller_reply' => $data['reply'], 'seller_reply_at' => now()]);

        return back()->with('status', 'Reply posted.');
    }

    public function edit(Listing $listing)
    {
        abort_unless($listing->user_id === auth()->id() || auth()->user()->role === 'admin', 403);

        return view('listings.edit', [
            'listing' => $listing,
            'categories' => $listing->categoriesForType(),
            'priceUnits' => $this->priceUnitsFor($listing->type),
            'types' => Listing::TYPES,
            'universities' => University::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Listing $listing)
    {
        abort_unless($listing->user_id === $request->user()->id || $request->user()->role === 'admin', 403);
        $type = $listing->type ?: 'product';
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'description' => 'nullable|string|max:4000',
            'price' => 'required|numeric|min:0',
            'negotiable' => 'nullable|boolean',
            'category' => 'required|string',
            'condition' => $type === 'product' ? 'required|in:new,used' : 'nullable|in:new,used',
            'price_unit' => $type === 'product' ? 'nullable' : 'required|in:'.implode(',', $this->priceUnitsFor($type)),
            'pickup_location' => 'nullable|string|max:160',
            'university_id' => 'required|exists:universities,id',
            'images' => 'nullable|array|max:5',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'kept_images' => 'nullable|array',
            'kept_images.*' => 'string|max:255',
            'cover_key' => 'nullable|string|max:255',
        ] + CoverVideos::rules());
        unset($data['kept_images'], $data['cover_key'], $data['cover_video'], $data['cover_video_duration'], $data['remove_cover_video']);

        $data['negotiable'] = $request->boolean('negotiable');
        if ($type === 'product') {
            $data['condition'] = $data['condition'] ?? 'used';
            $data['price_unit'] = null;
        }
        if ($this->shouldReplaceImages($request)) {
            $data['images'] = GalleryImages::store($request, 'images', 'listings', $listing->images ?: []);
        } else {
            unset($data['images']);
        }
        $data['cover_video'] = CoverVideos::store($request, 'listings/covers', $listing->cover_video);
        $listing->update($data);

        return redirect()->route('listings.show', $listing)->with('status', 'Listing updated.');
    }

    public function destroy(Listing $listing)
    {
        abort_unless($listing->user_id === auth()->id() || auth()->user()->role === 'admin', 403);
        $this->deleteListingMedia($listing);
        $listing->delete();

        return redirect()->route('listings.index')->with('status', 'Listing deleted.');
    }

    public function save(Listing $listing)
    {
        $user = auth()->user();
        $was = $user->savedListings()->where('listing_id', $listing->id)->exists();
        $was
            ? $user->savedListings()->detach($listing->id)
            : $user->savedListings()->attach($listing->id);

        return request()->expectsJson()
            ? response()->json(['ok' => true, 'active' => ! $was])
            : back();
    }

    public function sold(Listing $listing)
    {
        abort_unless($listing->user_id === auth()->id(), 403);
        $listing->update(['status' => $listing->status === 'sold' ? 'active' : 'sold']);

        return back();
    }

    private function deleteListingMedia(Listing $listing): void
    {
        foreach (array_filter($listing->images ?: []) as $path) {
            if (! str_starts_with($path, 'images/')) {
                Storage::disk('public')->delete($path);
            }
        }
        CoverVideos::delete($listing->cover_video);
    }

    private function shouldReplaceImages(Request $request): bool
    {
        return $request->hasFile('images')
            || $request->request->has('kept_images')
            || $request->request->has('cover_key')
            || $request->boolean('gallery_touched');
    }

    private function categoriesFor(string $type): array
    {
        return match ($type) {
            'service' => Listing::SERVICE_CATEGORIES,
            'housing' => Listing::HOUSING_CATEGORIES,
            default => Listing::CATEGORIES,
        };
    }

    private function priceUnitsFor(string $type): array
    {
        return match ($type) {
            'service' => Listing::SERVICE_PRICE_UNITS,
            'housing' => Listing::HOUSING_PRICE_UNITS,
            default => [],
        };
    }
}
