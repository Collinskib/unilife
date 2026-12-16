<x-app-layout>
    <x-slot:title>Edit Event</x-slot:title>
    <h1 class="text-2xl font-extrabold text-white tracking-tight mb-6">Edit Event <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>
    <form method="POST" action="{{ route('events.update', $event) }}" enctype="multipart/form-data" class="bg-uni-cream text-uni-ink rounded-[20px] p-5 md:p-7 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] space-y-5 max-w-2xl">
        @csrf @method('PUT')

        <div>
            <p class="text-[11px] font-extrabold uppercase tracking-widest text-uni-teal mb-3">✏️ Basics</p>
            <div class="space-y-4">
                <div><label class="text-sm font-bold">Event name <span class="font-normal text-uni-ink/50">(required)</span></label><input name="title" value="{{ old('title', $event->title) }}" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40"></div>
                @include('partials.image-uploader', [
                    'inputName' => 'gallery_images',
                    'label' => 'Event photos',
                    'existingImages' => collect($event->galleryImagePaths())->map(fn ($path, $index) => [
                        'key' => 'existing:'.$index,
                        'path' => $path,
                        'url' => $event->imageUrl($path),
                        'cover' => $index === 0,
                    ])->all(),
                ])
                @include('partials.cover-video-uploader', [
                    'label' => 'Event video cover',
                    'existingVideo' => $event->coverVideoUrl(),
                ])
                <div><label class="text-sm font-bold">Description</label><textarea name="description" rows="4" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40">{{ old('description', $event->description) }}</textarea></div>
            </div>
        </div>

        <div class="border-t border-uni-ink/10 pt-4">
            <p class="text-[11px] font-extrabold uppercase tracking-widest text-uni-teal mb-3">🗂️ Details</p>
            <div class="grid md:grid-cols-2 gap-4">
                <div><label class="text-sm font-bold">Category <span class="font-normal text-uni-ink/50">(required)</span></label><select name="category" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">@foreach($categories as $cat)<option @selected(old('category', $event->category)===$cat)>{{ $cat }}</option>@endforeach</select></div>
                <div><label class="text-sm font-bold">Hosting university <span class="font-normal text-uni-ink/50">(required)</span></label><select name="university_id" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">@foreach($universities as $u)<option value="{{ $u->id }}" @selected(old('university_id', $event->university_id)===$u->id)>{{ $u->name }}</option>@endforeach</select></div>
                <div><label class="text-sm font-bold">Max participants</label><input type="number" name="max_participants" value="{{ old('max_participants', $event->max_participants) }}" min="1" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40"></div>
                <div><label class="text-sm font-bold">Who can attend <span class="font-normal text-uni-ink/50">(required)</span></label><select name="eligibility" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink"><option value="all" @selected(old('eligibility', $event->eligibility)==='all')>All universities</option><option value="own_university" @selected(old('eligibility', $event->eligibility)==='own_university')>My university only</option></select></div><div><label class="text-sm font-bold">Visibility <span class="font-normal text-uni-ink/50">(required)</span></label><select name="visibility" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink"><option value="public" @selected(old('visibility', $event->visibility ?? 'public')==='public')>Public — listed for everyone</option><option value="invite" @selected(old('visibility', $event->visibility ?? 'public')==='invite')>Invite only — hidden, join via link</option></select></div>
            </div>
        </div>

        <div class="border-t border-uni-ink/10 pt-4">
            <p class="text-[11px] font-extrabold uppercase tracking-widest text-uni-teal mb-3">📅 When & where</p>
            <div class="grid md:grid-cols-2 gap-4">
                <div><label class="text-sm font-bold">Starts <span class="font-normal text-uni-ink/50">(required)</span></label><input type="datetime-local" name="starts_at" value="{{ old('starts_at', $event->starts_at->format('Y-m-d\TH:i')) }}" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink"></div>
                <div><label class="text-sm font-bold">Ends</label><input type="datetime-local" name="ends_at" value="{{ old('ends_at', $event->ends_at?->format('Y-m-d\TH:i')) }}" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink"></div>
                <div><label class="text-sm font-bold">Venue <span class="font-normal text-uni-ink/50">(required)</span></label><input name="venue" value="{{ old('venue', $event->venue) }}" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40"></div>
                <div><label class="text-sm font-bold">Link to a listed venue</label><select name="venue_id" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink"><option value="">— none —</option>@foreach($venues as $v)<option value="{{ $v->id }}" @selected((string) old('venue_id', $event->venue_id) === (string) $v->id)>{{ $v->name }}{{ $v->location ? ' · '.$v->location : '' }}</option>@endforeach</select></div>
                <div><label class="text-sm font-bold">Location details</label><input name="location" value="{{ old('location', $event->location) }}" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40"></div>
            </div>
        </div>

        <div class="border-t border-uni-ink/10 pt-4">
            <p class="text-[11px] font-extrabold uppercase tracking-widest text-uni-teal mb-3">💰 Ticketing</p>
            <div class="flex flex-wrap items-center gap-4">
                <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="is_paid" value="1" @checked(old('is_paid', $event->is_paid)) class="rounded text-uni-teal accent-uni-gold"> Paid event</label>
                <div class="flex items-center gap-2"><span class="text-sm text-uni-ink/60">KSh</span><input type="number" name="price" value="{{ old('price', $event->price) }}" min="0" step="0.01" class="w-28 rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink"></div>
            </div>
        </div>

        <div class="pt-2 flex items-center gap-3 sticky bottom-3 z-20 md:static">
            <button class="bg-uni-gold text-uni-tealdeep font-extrabold px-6 py-2.5 rounded-full hover:bg-uni-golddark active:scale-95 transition-all shadow-md" data-uni-pop>Save changes</button>
            <a href="{{ route('events.show', $event) }}" class="px-6 py-2.5 rounded-full font-semibold text-uni-ink/60 hover:text-uni-ink transition">Cancel</a>
        </div>
    </form>
</x-app-layout>
