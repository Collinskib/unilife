<x-app-layout>
    <x-slot:title>Edit Event</x-slot:title>
    <h1 class="text-2xl font-extrabold mb-6">Edit Event <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>
    <form method="POST" action="{{ route('events.update', $event) }}" enctype="multipart/form-data" class="bg-uni-cream text-uni-ink rounded-2xl p-5 md:p-7 space-y-4 max-w-2xl">
        @csrf @method('PUT')
        <div><label class="text-sm font-bold">Event name *</label><input name="title" value="{{ old('title', $event->title) }}" required class="mt-1 w-full rounded-xl border-uni-ink/15"></div>
        <div><label class="text-sm font-bold">Cover image</label><input type="file" name="cover_image" accept="image/*" class="mt-1 w-full text-sm">@if($event->cover_image)<img src="{{ $event->coverUrl() }}" class="mt-2 h-24 rounded-lg object-cover">@endif</div>
        <div><label class="text-sm font-bold">Description</label><textarea name="description" rows="4" class="mt-1 w-full rounded-xl border-uni-ink/15">{{ old('description', $event->description) }}</textarea></div>
        <div class="grid md:grid-cols-2 gap-4">
            <div><label class="text-sm font-bold">Category *</label><select name="category" class="mt-1 w-full rounded-xl border-uni-ink/15">@foreach($categories as $cat)<option @selected(old('category', $event->category)===$cat)>{{ $cat }}</option>@endforeach</select></div>
            <div><label class="text-sm font-bold">Hosting university *</label><select name="university_id" class="mt-1 w-full rounded-xl border-uni-ink/15">@foreach($universities as $u)<option value="{{ $u->id }}" @selected(old('university_id', $event->university_id)===$u->id)>{{ $u->name }}</option>@endforeach</select></div>
            <div><label class="text-sm font-bold">Starts *</label><input type="datetime-local" name="starts_at" value="{{ old('starts_at', $event->starts_at->format('Y-m-d\TH:i')) }}" required class="mt-1 w-full rounded-xl border-uni-ink/15"></div>
            <div><label class="text-sm font-bold">Ends</label><input type="datetime-local" name="ends_at" value="{{ old('ends_at', $event->ends_at?->format('Y-m-d\TH:i')) }}" class="mt-1 w-full rounded-xl border-uni-ink/15"></div>
            <div><label class="text-sm font-bold">Venue *</label><input name="venue" value="{{ old('venue', $event->venue) }}" required class="mt-1 w-full rounded-xl border-uni-ink/15"></div>
            <div><label class="text-sm font-bold">Link to a listed venue</label><select name="venue_id" class="mt-1 w-full rounded-xl border-uni-ink/15"><option value="">— none —</option>@foreach($venues as $v)<option value="{{ $v->id }}" @selected((string) old('venue_id', $event->venue_id) === (string) $v->id)>{{ $v->name }}{{ $v->location ? ' · '.$v->location : '' }}</option>@endforeach</select></div>
            <div><label class="text-sm font-bold">Location details</label><input name="location" value="{{ old('location', $event->location) }}" class="mt-1 w-full rounded-xl border-uni-ink/15"></div>
            <div><label class="text-sm font-bold">Max participants</label><input type="number" name="max_participants" value="{{ old('max_participants', $event->max_participants) }}" min="1" class="mt-1 w-full rounded-xl border-uni-ink/15"></div>
            <div><label class="text-sm font-bold">Who can attend *</label><select name="eligibility" class="mt-1 w-full rounded-xl border-uni-ink/15"><option value="all" @selected(old('eligibility', $event->eligibility)==='all')>All universities</option><option value="own_university" @selected(old('eligibility', $event->eligibility)==='own_university')>My university only</option></select></div>
        </div>
        <div class="flex items-center gap-4 pt-1">
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="is_paid" value="1" @checked(old('is_paid', $event->is_paid)) class="rounded text-uni-teal"> Paid event</label>
            <div class="flex items-center gap-2"><span class="text-sm text-uni-ink/60">KSh</span><input type="number" name="price" value="{{ old('price', $event->price) }}" min="0" step="0.01" class="w-28 rounded-xl border-uni-ink/15"></div>
        </div>
        <div class="pt-2 flex gap-3">
            <button class="bg-uni-gold text-uni-tealdeep font-bold px-6 py-2.5 rounded-full">Save changes</button>
            <a href="{{ route('events.show', $event) }}" class="px-6 py-2.5 rounded-full font-semibold text-uni-ink/60">Cancel</a>
        </div>
    </form>
</x-app-layout>
