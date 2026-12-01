<x-app-layout>
    <x-slot:title>List an Item</x-slot:title>
    <h1 class="text-2xl font-extrabold mb-1">List an Item <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>
    <p class="text-white/60 text-sm mb-6">Sell a product or advertise a service to students.</p>
    <form method="POST" action="{{ route('listings.store') }}" enctype="multipart/form-data" class="bg-uni-cream text-uni-ink rounded-2xl p-5 md:p-7 space-y-4 max-w-2xl">
        @csrf
        <div><label class="text-sm font-bold">Title *</label><input name="title" value="{{ old('title') }}" required class="mt-1 w-full rounded-xl border-uni-ink/15" placeholder="e.g. Used textbooks — Economics set"><x-input-error :messages="$errors->get('title')" class="mt-1"/></div>
        <div><label class="text-sm font-bold">Photos (up to 5)</label><input type="file" name="images[]" accept="image/*" multiple class="mt-1 w-full text-sm"></div>
        <div><label class="text-sm font-bold">Description</label><textarea name="description" rows="3" class="mt-1 w-full rounded-xl border-uni-ink/15" placeholder="Condition, details, why you're selling…">{{ old('description') }}</textarea></div>
        <div class="grid md:grid-cols-2 gap-4">
            <div><label class="text-sm font-bold">Price (KSh) *</label><input type="number" name="price" value="{{ old('price') }}" min="0" step="0.01" required class="mt-1 w-full rounded-xl border-uni-ink/15"><x-input-error :messages="$errors->get('price')" class="mt-1"/></div>
            <div><label class="text-sm font-bold">Category *</label><select name="category" class="mt-1 w-full rounded-xl border-uni-ink/15">@foreach($categories as $cat)<option @selected(old('category')===$cat)>{{ $cat }}</option>@endforeach</select></div>
            <div><label class="text-sm font-bold">Condition *</label><select name="condition" class="mt-1 w-full rounded-xl border-uni-ink/15"><option value="new" @selected(old('condition')==='new')>New</option><option value="used" @selected(old('condition','used')==='used')>Used</option></select></div>
            <div><label class="text-sm font-bold">University *</label><select name="university_id" class="mt-1 w-full rounded-xl border-uni-ink/15">@foreach($universities as $u)<option value="{{ $u->id }}" @selected(old('university_id', auth()->user()->university_id)===$u->id)>{{ $u->name }}</option>@endforeach</select></div>
            <div><label class="text-sm font-bold">Pickup location</label><input name="pickup_location" value="{{ old('pickup_location') }}" class="mt-1 w-full rounded-xl border-uni-ink/15" placeholder="e.g. Campus main gate"></div>
            <div class="flex items-end pb-1"><label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="negotiable" value="1" @checked(old('negotiable')) class="rounded text-uni-teal"> Price negotiable</label></div>
        </div>
        <div class="pt-2 flex gap-3">
            <button class="bg-uni-gold text-uni-tealdeep font-bold px-6 py-2.5 rounded-full">Publish listing</button>
            <a href="{{ route('listings.index') }}" class="px-6 py-2.5 rounded-full font-semibold text-uni-ink/60">Cancel</a>
        </div>
    </form>
</x-app-layout>
