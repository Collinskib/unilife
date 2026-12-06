<x-app-layout>
    <x-slot:title>Edit {{ $types[$listing->type] ?? 'Listing' }}</x-slot:title>
    <h1 class="text-2xl font-extrabold text-white tracking-tight mb-6">Edit {{ $types[$listing->type] ?? 'Listing' }} <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>
    <form method="POST" action="{{ route('listings.update', $listing) }}" enctype="multipart/form-data" class="bg-uni-cream text-uni-ink rounded-[20px] p-5 md:p-7 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] space-y-4 max-w-2xl">
        @csrf @method('PUT')
        <div><label class="text-sm font-bold">Title *</label><input name="title" value="{{ old('title', $listing->title) }}" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40"></div>
        <div><label class="text-sm font-bold">Replace photos</label><input type="file" id="edit-images" name="images[]" accept="image/*" multiple class="mt-1 w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-uni-teal file:text-uni-gold file:px-4 file:py-1.5 file:text-xs file:font-bold hover:file:bg-uni-tealdeep transition">@if($listing->images)<div class="flex gap-2 mt-2 flex-wrap">@foreach($listing->images as $img)<img src="{{ $listing->imageUrl($img) }}" class="h-14 w-14 rounded-lg object-cover ring-1 ring-black/10">@endforeach</div>@endif<div id="edit-preview" class="mt-2 grid grid-cols-4 sm:grid-cols-6 gap-2"></div></div>
        <div><label class="text-sm font-bold">Description</label><textarea name="description" rows="3" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40">{{ old('description', $listing->description) }}</textarea></div>
        <div class="grid md:grid-cols-2 gap-4">
            <div><label class="text-sm font-bold">{{ ($listing->type ?? 'product') === 'housing' ? 'Rent / price (KSh)' : 'Price (KSh)' }} *</label><input type="number" name="price" value="{{ old('price', $listing->price) }}" min="0" step="0.01" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40"></div>
            @if(($listing->type ?? 'product') !== 'product')
                <div><label class="text-sm font-bold">Priced</label><select name="price_unit" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">
                    @foreach($priceUnits as $u)<option value="{{ $u }}" @selected(old('price_unit', $listing->price_unit)===$u)>{{ ['fixed' => 'Fixed price', 'hour' => 'Per hour', 'session' => 'Per session', 'month' => 'Per month', 'week' => 'Per week', 'semester' => 'Per semester'][$u] ?? $u }}</option>@endforeach
                </select></div>
            @endif
            <div><label class="text-sm font-bold">Category *</label><select name="category" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">@foreach($categories as $cat)<option @selected(old('category', $listing->category)===$cat)>{{ $cat }}</option>@endforeach</select></div>
            @if(($listing->type ?? 'product') === 'product')
                <div><label class="text-sm font-bold">Condition *</label><select name="condition" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink"><option value="new" @selected(old('condition', $listing->condition)==='new')>New</option><option value="used" @selected(old('condition', $listing->condition)==='used')>Used</option></select></div>
            @endif
            <div><label class="text-sm font-bold">University *</label><select name="university_id" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">@foreach($universities as $u)<option value="{{ $u->id }}" @selected(old('university_id', $listing->university_id)===$u->id)>{{ $u->name }}</option>@endforeach</select></div>
            <div><label class="text-sm font-bold">{{ ($listing->type ?? 'product') === 'housing' ? 'Area / location' : 'Pickup location' }}</label><input name="pickup_location" value="{{ old('pickup_location', $listing->pickup_location) }}" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40"></div>
            <div class="flex items-end pb-1"><label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="negotiable" value="1" @checked(old('negotiable', $listing->negotiable)) class="rounded text-uni-teal accent-uni-gold"> Price negotiable</label></div>
        </div>
        <div class="pt-2 flex items-center gap-3 sticky bottom-3">
            <button class="bg-uni-gold text-uni-tealdeep font-extrabold px-6 py-2.5 rounded-full hover:bg-uni-golddark active:scale-95 transition-all shadow-md">Save changes</button>
            <a href="{{ route('listings.show', $listing) }}" class="px-6 py-2.5 rounded-full font-semibold text-uni-ink/60 hover:text-uni-ink transition">Cancel</a>
        </div>
    </form>

    <script>
    (function () {
        var input = document.getElementById('edit-images');
        var grid = document.getElementById('edit-preview');
        input.addEventListener('change', function () {
            grid.innerHTML = '';
            [...input.files].forEach(function (f) {
                var cell = document.createElement('div');
                cell.className = 'relative aspect-square rounded-xl overflow-hidden ring-1 ring-black/10';
                var img = document.createElement('img');
                img.src = URL.createObjectURL(f); img.className = 'w-full h-full object-cover';
                cell.appendChild(img); grid.appendChild(cell);
            });
        });
    })();
    </script>
</x-app-layout>
