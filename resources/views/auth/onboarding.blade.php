<x-guest-layout>
    @php
        $stepFields = [
            1 => ['name', 'username'],
            2 => ['phone'],
            3 => ['university_id', 'campus_id', 'course', 'year_of_study'],
            4 => ['county_id', 'gender'],
            5 => ['avatar'],
        ];
        $initStep = 1;
        foreach ($stepFields as $s => $fields) {
            if (collect($fields)->contains(fn($f) => $errors->has($f))) { $initStep = $s; break; }
        }
    @endphp

    <div x-data="formWizard({{ $initStep }}, 5, ['About you', 'How we reach you', 'Your studies', 'Where you\u2019re from', 'Your photo'])">
        <h1 class="text-xl font-extrabold text-center">Karibu, {{ Str::before($user->name, ' ') }} 👋</h1>
        <p class="text-sm text-uni-ink/60 text-center mb-4">Just a few details and you're in.</p>

        {{-- Progress --}}
        <div class="flex gap-1.5 mb-2" aria-hidden="true">
            <template x-for="i in total" :key="i">
                <span class="h-1.5 flex-1 rounded-full transition-all duration-500"
                      :class="i <= step ? 'bg-uni-gold shadow-[0_0_8px_rgba(245,184,0,0.5)]' : 'bg-uni-teal/10'"></span>
            </template>
        </div>
        <p class="text-xs font-semibold text-uni-ink/50 mb-5 text-center">
            Step <span x-text="step"></span> of <span x-text="total"></span> — <span x-text="titles[step - 1]"></span>
        </p>

        <form method="POST" action="{{ route('onboarding.store') }}" class="space-y-4" enctype="multipart/form-data"
              x-on:keydown.enter="if (step < total) { $event.preventDefault(); next(); }"
              x-on:mousedown="guardSelectPress($event)"
              x-on:click="openSelect($event)">
            @csrf

            {{-- Step 1: About you --}}
            <div x-show="step === 1" tabindex="-1" x-transition.opacity.duration.200ms class="space-y-4">
                <div>
                    <x-input-label for="name" value="Full name *" />
                    <x-text-input id="name" class="block mt-1 w-full rounded-xl" type="text" name="name" :value="old('name', $user->name)" required autofocus placeholder="Jane Wanjiru" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="username" value="Username *" />
                    <x-text-input id="username" class="block mt-1 w-full rounded-xl" type="text" name="username" :value="old('username', $user->username)" required placeholder="janew" />
                    <p class="mt-1 text-xs text-uni-ink/50">This is how other students will find you.</p>
                    <x-input-error :messages="$errors->get('username')" class="mt-1" />
                </div>
            </div>

            {{-- Step 2: Contact --}}
            <div x-show="step === 2" tabindex="-1" x-transition.opacity.duration.200ms class="space-y-4">
                <div>
                    <x-input-label for="email" value="Email" />
                    <x-text-input id="email" class="block mt-1 w-full rounded-xl opacity-70" type="email" :value="$user->email" disabled />
                    <p class="mt-1 text-xs text-uni-ink/50">From your Google account — verified ✓</p>
                </div>
                <div>
                    <x-input-label for="phone" value="Phone (optional)" />
                    <x-text-input id="phone" class="block mt-1 w-full rounded-xl" type="tel" name="phone" :value="old('phone', $user->phone)" placeholder="07XX XXX XXX" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                </div>
            </div>

            {{-- Step 3: Studies --}}
            <div x-show="step === 3" tabindex="-1" x-transition.opacity.duration.200ms class="space-y-4">
                <div>
                    <x-input-label for="university_id" value="University *" />
                    <select id="university_id" name="university_id" required class="block mt-1 w-full rounded-xl border-gray-300 text-sm">
                        <option value="">Choose your university</option>
                        @foreach($universities as $u)<option value="{{ $u->id }}" @selected(old('university_id', $user->university_id)==$u->id)>{{ $u->name }}</option>@endforeach
                    </select>
                    <x-input-error :messages="$errors->get('university_id')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="campus_id" value="Campus" />
                    <select id="campus_id" name="campus_id" disabled class="block mt-1 w-full rounded-xl border-gray-300 text-sm disabled:opacity-60">
                        <option value="">Pick a university first</option>
                    </select>
                    <x-input-error :messages="$errors->get('campus_id')" class="mt-1" />
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div class="col-span-2">
                        <x-input-label for="course" value="Course *" />
                        <x-text-input id="course" class="block mt-1 w-full rounded-xl" type="text" name="course" :value="old('course', $user->course)" required placeholder="BSc Computer Science" />
                        <x-input-error :messages="$errors->get('course')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="year_of_study" value="Year *" />
                        <select id="year_of_study" name="year_of_study" required class="block mt-1 w-full rounded-xl border-gray-300 text-sm">
                            @for($y=1;$y<=7;$y++)<option value="{{ $y }}" @selected(old('year_of_study', $user->year_of_study)==$y)>Y{{ $y }}</option>@endfor
                        </select>
                    </div>
                </div>
            </div>

            {{-- Step 4: Where you're from --}}
            <div x-show="step === 4" tabindex="-1" x-transition.opacity.duration.200ms class="space-y-4">
                <div>
                    <x-input-label for="county_id" value="Home county *" />
                    <select id="county_id" name="county_id" required class="block mt-1 w-full rounded-xl border-gray-300 text-sm">
                        <option value="">County</option>
                        @foreach($counties as $c)<option value="{{ $c->id }}" @selected(old('county_id', $user->county_id)==$c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                    <x-input-error :messages="$errors->get('county_id')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="gender" value="Gender (optional)" />
                    <select id="gender" name="gender" class="block mt-1 w-full rounded-xl border-gray-300 text-sm">
                        <option value="">—</option><option @selected(old('gender', $user->gender)==='female')>Female</option><option @selected(old('gender', $user->gender)==='male')>Male</option><option value="prefer not to say" @selected(old('gender', $user->gender)==='prefer not to say')>Rather not say</option>
                    </select>
                </div>
            </div>

            {{-- Step 5: Profile photo --}}
            <div x-show="step === 5" tabindex="-1" x-transition.opacity.duration.200ms class="space-y-4">
                <div class="flex flex-col items-center">
                    <label for="avatar" class="cursor-pointer group">
                        <span id="avatarprev" class="w-24 h-24 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center text-3xl font-extrabold overflow-hidden group-hover:ring-4 group-hover:ring-uni-gold/50 transition">
                            @if($user->avatar)<img src="{{ Storage::url($user->avatar) }}" class="w-full h-full object-cover">@else{{ Str::upper(Str::substr($user->name, 0, 1)) }}@endif
                        </span>
                        <span class="block text-center text-xs font-bold text-uni-teal mt-2 group-hover:underline">Tap to add a photo</span>
                    </label>
                    <input id="avatar" type="file" name="avatar" accept="image/*" class="hidden">
                    <p class="mt-2 text-xs text-uni-ink/50 text-center">A clear face pic helps classmates recognise you. You can skip this.</p>
                    <x-input-error :messages="$errors->get('avatar')" class="mt-1" />
                </div>
            </div>

            {{-- Navigation --}}
            <div class="flex items-center gap-3 pt-1">
                <button type="button" x-show="step > 1" x-on:click="prev()"
                        class="text-sm font-bold text-uni-ink/60 hover:text-uni-teal transition px-3 py-2">
                    ← Back
                </button>
                <button type="button" x-show="step < total" x-on:click="next()"
                        class="flex-1 bg-uni-gold hover:bg-uni-golddark text-uni-tealdeep font-extrabold py-3 rounded-full transition">
                    Continue →
                </button>
                <button type="submit" x-show="step === total"
                        class="flex-1 bg-uni-gold hover:bg-uni-golddark text-uni-tealdeep font-extrabold py-3 rounded-full transition">
                    Let's go 🎓
                </button>
            </div>
            <p class="text-center text-xs text-uni-ink/50">You can change all of this later in your profile.</p>
        </form>
    </div>

    <script>
        const campuses = @json($universities->mapWithKeys(fn($u) => [$u->id => $u->campuses->map(fn($c) => ['id' => $c->id, 'name' => $c->name])]));
        const uniSel = document.getElementById('university_id');
        const campSel = document.getElementById('campus_id');
        uniSel.addEventListener('change', () => {
            const list = campuses[uniSel.value] || [];
            campSel.disabled = !uniSel.value;
            campSel.innerHTML = uniSel.value
                ? (list.length === 1
                    ? `<option value="${list[0].id}">${list[0].name} (only campus)</option>`
                    : '<option value="">Main / select later</option>')
                : '<option value="">Pick a university first</option>';
            if (list.length > 1) list.forEach(c => campSel.add(new Option(c.name, c.id)));
        });
        uniSel.dispatchEvent(new Event('change'));
        @if(old('campus_id', $user->campus_id)) campSel.value = {{ old('campus_id', $user->campus_id) }}; @endif
        const av=document.getElementById('avatar'),pv=document.getElementById('avatarprev');
        av.addEventListener('change',()=>{
            if(av.files&&av.files[0]){const u=URL.createObjectURL(av.files[0]);pv.innerHTML='<img src="'+u+'" class="w-full h-full object-cover">';}
        });
    </script>
</x-guest-layout>
