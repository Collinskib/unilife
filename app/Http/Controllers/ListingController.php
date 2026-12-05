<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\University;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $search = $request->query('q');
        $category = $request->query('category');
        $universityId = $request->query('university_id');
        $maxPrice = $request->query('max_price');
        $scope = $request->query('scope', 'all');

        $query = Listing::with(['seller', 'university'])->where('status', 'active');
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
        $savedIds = $user->savedListings()->pluck('listings.id')->flip();

        return view('listings.index', [
            'listings' => $listings,
            'savedIds' => $savedIds,
            'categories' => Listing::CATEGORIES,
            'universities' => University::orderBy('name')->get(),
            'filters' => compact('search', 'category', 'universityId', 'maxPrice', 'scope'),
        ]);
    }

    public function create()
    {
        return view('listings.create', [
            'categories' => Listing::CATEGORIES,
            'universities' => University::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'description' => 'nullable|string|max:4000',
            'price' => 'required|numeric|min:0',
            'negotiable' => 'nullable|boolean',
            'category' => 'required|string',
            'condition' => 'required|in:new,used',
            'pickup_location' => 'nullable|string|max:160',
            'university_id' => 'required|exists:universities,id',
            'images.*' => 'nullable|image|max:5120',
        ]);

        $data['user_id'] = $request->user()->id;
        $data['negotiable'] = $request->boolean('negotiable');
        $paths = [];
        if ($request->hasFile('images')) {
            foreach (array_slice($request->file('images'), 0, 5) as $img) {
                $paths[] = $img->store('listings', 'public');
            }
        }
        $data['images'] = $paths ?: null;

        $listing = Listing::create($data);

        return redirect()->route('listings.show', $listing)->with('status', 'Listing published!');
    }

    public function show(Listing $listing)
    {
        $listing->load(['seller.university', 'university']);
        $user = auth()->user();

        return view('listings.show', [
            'listing' => $listing,
            'saved' => $user->savedListings()->where('listings.id', $listing->id)->exists(),
            'isOwner' => $listing->user_id === $user->id,
            'sellerListings' => $listing->seller->listings()->where('status', 'active')->where('id', '!=', $listing->id)->limit(4)->get(),
        ]);
    }

    public function edit(Listing $listing)
    {
        abort_unless($listing->user_id === auth()->id() || auth()->user()->role === 'admin', 403);

        return view('listings.edit', [
            'listing' => $listing,
            'categories' => Listing::CATEGORIES,
            'universities' => University::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Listing $listing)
    {
        abort_unless($listing->user_id === $request->user()->id || $request->user()->role === 'admin', 403);
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'description' => 'nullable|string|max:4000',
            'price' => 'required|numeric|min:0',
            'negotiable' => 'nullable|boolean',
            'category' => 'required|string',
            'condition' => 'required|in:new,used',
            'pickup_location' => 'nullable|string|max:160',
            'university_id' => 'required|exists:universities,id',
            'images.*' => 'nullable|image|max:5120',
        ]);
        $data['negotiable'] = $request->boolean('negotiable');
        if ($request->hasFile('images')) {
            $paths = [];
            foreach (array_slice($request->file('images'), 0, 5) as $img) {
                $paths[] = $img->store('listings', 'public');
            }
            $data['images'] = $paths;
        }
        $listing->update($data);

        return redirect()->route('listings.show', $listing)->with('status', 'Listing updated.');
    }

    public function destroy(Listing $listing)
    {
        abort_unless($listing->user_id === auth()->id() || auth()->user()->role === 'admin', 403);
        $listing->delete();

        return redirect()->route('listings.index')->with('status', 'Listing deleted.');
    }

    public function save(Listing $listing)
    {
        $user = auth()->user();
        $user->savedListings()->where('listing_id', $listing->id)->exists()
            ? $user->savedListings()->detach($listing->id)
            : $user->savedListings()->attach($listing->id);

        return back();
    }

    public function sold(Listing $listing)
    {
        abort_unless($listing->user_id === auth()->id(), 403);
        $listing->update(['status' => $listing->status === 'sold' ? 'active' : 'sold']);

        return back();
    }
}
