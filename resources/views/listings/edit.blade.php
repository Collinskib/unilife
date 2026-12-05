<x-app-layout>
    <x-slot:title>Edit {{ $types[$listing->type] ?? 'Listing' }}</x-slot:title>
    <h1 class="text-2xl font-extrabold mb-6">Edit {{ $types[$listing->type] ?? 'Listing' }} <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>
    <form method="POST" action="{{ route('listings.update', $listing) }}" enctype="multipart/form-data" class="bg-uni-cream text-uni-ink rounded-2xl p-5 md:p-7 space-y-4 max-w-2xl">
        @csrf @method('PUT')
        <div><label class="text-sm font-bold">Title *</label><input name="title" value="{{ old('title', $listing->title) }}" required class="mt-1 w-full rounded-xl border-uni-ink/15"></div>
        <div><label class="text-sm font-bold">Replace photos</label><input type="file" name="images[]" accept="image/*" multiple class="mt-1 w-full text-sm">@if($listing->images)<div class="flex gap-2 mt-2">@foreach($listing->images as $img)<img src="{{ $listing->imageUrl($img) }}" class="h-14 w-14 rounded-lg object-cover">@endforeach</div>@endif</div>
        <div><label class="text-sm font-bold">Description</label><textarea name="description" rows="3" class="mt-1 w-full rounded-xl border-uni-ink/15">{{ old('description', $listing->description) }}</textarea></div>
        <div class="grid md:grid-cols-2 gap-4">
            <div><label class="text-sm font-bold">{{ ($listing->type ?? 'product') === 'housing' ? 'Rent / price (KSh)' : 'Price (KSh)' }} *</label><input type="number" name="price" value="{{ old('price', $listing->price) }}" min="0" step="0.01" required class="mt-1 w-full rounded-xl border-uni-ink/15"></div>
            @if(($listing->type ?? 'product') !== 'product')
                <div><label class="text-sm font-bold">Priced</label><select name="price_unit" class="mt-1 w-full rounded-xl border-uni-ink/15">
                    @foreach($priceUnits as $u)<option value="{{ $u }}" @selected(old('price_unit', $listing->price_unit)===$u)>{{ ['fixed' => 'Fixed price', 'hour' => 'Per hour', 'session' => 'Per session', 'month' => 'Per month', 'week' => 'Per week', 'semester' => 'Per semester'][$u] ?? $u }}</option>@endforeach
                </select></div>
            @endif
            <div><label class="text-sm font-bold">Category *</label><select name="category" class="mt-1 w-full rounded-xl border-uni-ink/15">@foreach($categories as $cat)<option @selected(old('category', $listing->category)===$cat)>{{ $cat }}</option>@endforeach</select></div>
            @if(($listing->type ?? 'product') === 'product')
                <div><label class="text-sm font-bold">Condition *</label><select name="condition" class="mt-1 w-full rounded-xl border-uni-ink/15"><option value="new" @selected(old('condition', $listing->condition)==='new')>New</option><option value="used" @selected(old('condition', $listing->condition)==='used')>Used</option></select></div>
            @endif
            <div><label class="text-sm font-bold">University *</label><select name="university_id" class="mt-1 w-full rounded-xl border-uni-ink/15">@foreach($universities as $u)<option value="{{ $u->id }}" @selected(old('university_id', $listing->university_id)===$u->id)>{{ $u->name }}</option>@endforeach</select></div>
            <div><label class="text-sm font-bold">{{ ($listing->type ?? 'product') === 'housing' ? 'Area / location' : 'Pickup location' }}</label><input name="pickup_location" value="{{ old('pickup_location', $listing->pickup_location) }}" class="mt-1 w-full rounded-xl border-uni-ink/15"></div>
            <div class="flex items-end pb-1"><label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="negotiable" value="1" @checked(old('negotiable', $listing->negotiable)) class="rounded text-uni-teal"> Price negotiable</label></div>
        </div>
        <div class="pt-2 flex gap-3">
            <button class="bg-uni-gold text-uni-tealdeep font-bold px-6 py-2.5 rounded-full">Save changes</button>
            <a href="{{ route('listings.show', $listing) }}" class="px-6 py-2.5 rounded-full font-semibold text-uni-ink/60">Cancel</a>
        </div>
    </form>
</x-app-layout>
