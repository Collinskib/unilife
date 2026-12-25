<x-app-layout>
    <x-slot:title>Create Event</x-slot:title>
    <h1 class="text-2xl font-extrabold text-white tracking-tight mb-1">Create Event <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>
    <p class="text-white/60 text-sm mb-6">Tell students what's happening on campus.</p>

    <form method="POST" action="{{ route('events.store') }}" enctype="multipart/form-data" class="bg-uni-cream text-uni-ink rounded-[20px] p-5 md:p-7 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] space-y-5 max-w-2xl">
        @csrf

        <div>
            <p class="text-[11px] font-extrabold uppercase tracking-widest text-uni-teal mb-3">✏️ Basics</p>
            <div class="space-y-4">
                <div>
                    <label class="text-sm font-bold">Event name <span class="font-normal text-uni-ink/50">(required)</span></label>
                    <input name="title" value="{{ old('title') }}" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40" placeholder="e.g. Campus Open Mic">
                    <x-input-error :messages="$errors->get('title')" class="mt-1" />
                </div>
                @include('partials.image-uploader', ['inputName' => 'gallery_images', 'label' => 'Event photos'])
                @include('partials.cover-video-uploader', ['label' => 'Event video cover'])
                <div>
                    <label class="text-sm font-bold">Description</label>
                    <textarea name="description" rows="4" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40" placeholder="What's this event about?">{{ old('description') }}</textarea>
                </div>
            </div>
        </div>

        <div class="border-t border-uni-ink/10 pt-4">
            <p class="text-[11px] font-extrabold uppercase tracking-widest text-uni-teal mb-3">🗂️ Details</p>
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm font-bold">Category <span class="font-normal text-uni-ink/50">(required)</span></label>
                    <select name="category" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">@foreach($categories as $cat)<option @selected(old('category')===$cat)>{{ $cat }}</option>@endforeach</select>
                </div>
                <div>
                    <label class="text-sm font-bold">Hosting university <span class="font-normal text-uni-ink/50">(required)</span></label>
                    <select name="university_id" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">@foreach($universities as $u)<option value="{{ $u->id }}" @selected(old('university_id', auth()->user()->university_id)===$u->id)>{{ $u->name }}</option>@endforeach</select>
                </div>
                <div>
                    <label class="text-sm font-bold">Max participants</label>
                    <input type="number" name="max_participants" value="{{ old('max_participants') }}" min="1" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40" placeholder="Unlimited">
                </div>
                <div>
                    <label class="text-sm font-bold">Who can attend <span class="font-normal text-uni-ink/50">(required)</span></label>
                    <select name="eligibility" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">
                        <option value="all" @selected(old('eligibility')==='all')>All universities</option>
                        <option value="own_university" @selected(old('eligibility')==='own_university')>My university only</option>
                    </select>
                </div>
                <div>
                    <label class="text-sm font-bold">Visibility <span class="font-normal text-uni-ink/50">(required)</span></label>
                    <select name="visibility" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">
                        <option value="public" @selected(old('visibility', 'public')==='public')>Public — listed for everyone</option>
                        <option value="invite" @selected(old('visibility')==='invite')>Invite only — hidden, join via link</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="border-t border-uni-ink/10 pt-4">
            <p class="text-[11px] font-extrabold uppercase tracking-widest text-uni-teal mb-3">📅 When & where</p>
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm font-bold">Starts <span class="font-normal text-uni-ink/50">(required)</span></label>
                    <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required min="{{ now()->format('Y-m-d\TH:i') }}" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">
                    <x-input-error :messages="$errors->get('starts_at')" class="mt-1" />
                </div>
                <div>
                    <label class="text-sm font-bold">Ends</label>
                    <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">
                    <p id="durationHint" class="hidden mt-1 text-xs font-semibold text-uni-golddark"></p>
                </div>
                <div>
                    <label class="text-sm font-bold">Venue <span class="font-normal text-uni-ink/50">(required)</span></label>
                    <input name="venue" value="{{ old('venue') }}" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40" placeholder="e.g. Student Centre">
                    <x-input-error :messages="$errors->get('venue')" class="mt-1" />
                </div>
                <div>
                    <label class="text-sm font-bold">Link to a listed venue <span class="font-normal text-uni-ink/50">(optional)</span></label>
                    <select name="venue_id" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink">
                        <option value="">— none —</option>
                        @foreach($venues as $v)<option value="{{ $v->id }}" @selected((string) old('venue_id') === (string) $v->id)>{{ $v->name }}{{ $v->location ? ' · '.$v->location : '' }}</option>@endforeach
                    </select>
                    <p class="text-xs text-uni-ink/50 mt-1">Listed venues appear in "Where should I go?" with their upcoming events.</p>
                </div>
                <div>
                    <label class="text-sm font-bold">Location details</label>
                    <input name="location" value="{{ old('location') }}" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40" placeholder="e.g. Main campus, hall B">
                </div>
            </div>
        </div>

        <div class="border-t border-uni-ink/10 pt-4">
            <p class="text-[11px] font-extrabold uppercase tracking-widest text-uni-teal mb-3">💰 Ticketing</p>
            <div class="flex flex-wrap items-center gap-4">
                <label class="flex items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="is_paid" value="1" @checked(old('is_paid')) class="rounded text-uni-teal accent-uni-gold"> Paid event
                </label>
                <div class="flex items-center gap-2">
                    <span class="text-sm text-uni-ink/70">KSh</span>
                    <input type="number" name="price" value="{{ old('price') }}" min="0" step="0.01" class="w-28 rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink" placeholder="0.00">
                </div>
            </div>
        </div>

        <div class="pt-2 flex items-center gap-3 sticky bottom-3 z-20 md:static">
            <button class="bg-uni-gold text-uni-tealdeep font-extrabold px-6 py-2.5 rounded-full hover:bg-uni-golddark active:scale-95 transition-all shadow-md" data-uni-pop>Publish event</button>
            <a href="{{ route('events.index') }}" class="px-6 py-2.5 rounded-full font-semibold text-uni-ink/70 hover:text-uni-ink transition">Cancel</a>
        </div>
    </form>
<script>
    (function(){
        var st=document.querySelector('input[name=starts_at]'),en=document.querySelector('input[name=ends_at]'),hint=document.getElementById('durationHint');
        if(!st||!en||!hint)return;
        function check(){
            hint.classList.add('hidden');
            if(!st.value||!en.value)return;
            var ms=new Date(en.value)-new Date(st.value);
            if(ms<=0)return;
            var h=ms/36e5;
            if(h>12){
                hint.textContent='⚠ This event runs for '+Math.round(h)+' hours across multiple days — visitors will see both dates. Double-check the end time.';
                hint.classList.remove('hidden');
            }
        }
        st.addEventListener('change',check);en.addEventListener('change',check);
    })();
    </script>
</x-app-layout>
