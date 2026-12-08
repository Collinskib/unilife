<x-app-layout>
    <x-slot:title>{{ $types[$type] === 'Marketplace' ? 'List an Item' : 'Post '.$types[$type] }}</x-slot:title>
    <h1 class="text-2xl font-extrabold text-white tracking-tight mb-1">{{ $types[$type] === 'Marketplace' ? 'List an Item' : 'Post '.$types[$type] }} <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>
    <p class="text-white/60 text-sm mb-6">{{ $type === 'product' ? 'Sell a product to students.' : ($type === 'service' ? 'Offer a service — tutoring, repairs, beauty, deliveries and more.' : 'Post a room, bedsitter or apartment for students.') }}</p>
    <form method="POST" action="{{ route('listings.store') }}" enctype="multipart/form-data" class="bg-uni-cream text-uni-ink rounded-[20px] p-5 md:p-7 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] space-y-4 max-w-2xl">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">
        <div><label class="text-sm font-bold">{{ $type === 'housing' ? 'Title (e.g. Single room off-campus, Kahawa West)' : ($type === 'service' ? 'Title (e.g. Math tutoring — KU & UoN)' : 'Title') }} *</label><input name="title" value="{{ old('title') }}" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40" placeholder="{{ $type === 'product' ? 'e.g. Used textbooks — Economics set' : 'Give it a clear title…' }}"><x-input-error :messages="$errors->get('title')" class="mt-1"/></div>
        @include('partials.image-uploader', ['inputName' => 'images', 'label' => 'Photos'])
        @include('partials.cover-video-uploader', ['label' => 'Short video cover'])
        <div><label class="text-sm font-bold">Description</label><textarea name="description" rows="3" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40" placeholder="{{ $type === 'housing' ? 'Size, amenities, house rules, deposit…' : ($type === 'service' ? 'What you offer, availability, experience…' : 'Condition, details, why you\'re selling…') }}">{{ old('description') }}</textarea></div>
        <div class="grid md:grid-cols-2 gap-4">
            <div><label class="text-sm font-bold">{{ $type === 'housing' ? 'Rent / price (KSh)' : 'Price (KSh)' }} *</label><input type="number" name="price" value="{{ old('price') }}" min="0" step="0.01" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40"><x-input-error :messages="$errors->get('price')" class="mt-1"/></div>
            @if($type !== 'product')
                <div><label class="text-sm font-bold">Priced</label><select name="price_unit" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">@foreach($priceUnits as $u)<option value="{{ $u }}" @selected(old('price_unit')===$u)>{{ ['fixed' => 'Fixed price', 'hour' => 'Per hour', 'session' => 'Per session', 'month' => 'Per month', 'week' => 'Per week', 'semester' => 'Per semester'][$u] ?? $u }}</option>@endforeach</select><x-input-error :messages="$errors->get('price_unit')" class="mt-1"/></div>
            @endif
            <div><label class="text-sm font-bold">Category *</label><select name="category" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">@foreach($categories as $cat)<option @selected(old('category')===$cat)>{{ $cat }}</option>@endforeach</select></div>
            @if($type === 'product')
                <div><label class="text-sm font-bold">Condition *</label><select name="condition" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink"><option value="new" @selected(old('condition')==='new')>New</option><option value="used" @selected(old('condition','used')==='used')>Used</option></select></div>
            @endif
            <div><label class="text-sm font-bold">University *</label><select name="university_id" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">@foreach($universities as $u)<option value="{{ $u->id }}" @selected(old('university_id', auth()->user()->university_id)===$u->id)>{{ $u->name }}</option>@endforeach</select></div>
            <div><label class="text-sm font-bold">{{ $type === 'housing' ? 'Area / location' : 'Pickup / contact location' }}</label><input name="pickup_location" value="{{ old('pickup_location') }}" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40" placeholder="{{ $type === 'housing' ? 'e.g. Kahawa West, near Kasarani road' : 'e.g. Campus main gate' }}"></div>
            <div class="flex items-end pb-1"><label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="negotiable" value="1" @checked(old('negotiable')) class="rounded text-uni-teal accent-uni-gold"> Price negotiable</label></div>
        </div>
        <div class="pt-2 flex items-center gap-3 sticky bottom-3 z-20 md:static">
            <button class="bg-uni-gold text-uni-tealdeep font-extrabold px-6 py-2.5 rounded-full hover:bg-uni-golddark active:scale-95 transition-all shadow-md" data-uni-pop>{{ $type === 'product' ? 'Publish listing' : 'Publish' }}</button>
            <a href="{{ route('listings.index', ['type' => $type]) }}" class="px-6 py-2.5 rounded-full font-semibold text-uni-ink/60 hover:text-uni-ink transition">Cancel</a>
        </div>
    </form>

</x-app-layout>
