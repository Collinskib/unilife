<x-guest-layout>
    @php
        $stepFields = [
            1 => ['name', 'username'],
            2 => ['email', 'phone'],
            3 => ['university_id', 'campus_id', 'course', 'year_of_study'],
            4 => ['county_id', 'gender'],
            5 => ['password', 'password_confirmation', 'terms'],
        ];
        $initStep = 1;
        foreach ($stepFields as $s => $fields) {
            if (collect($fields)->contains(fn($f) => $errors->has($f))) { $initStep = $s; break; }
        }
    @endphp

    <div x-data="regWizard({{ $initStep }})">
        <h1 class="text-xl font-extrabold text-center">Join UniLife</h1>
        <p class="text-sm text-uni-ink/60 text-center mb-4">Connect with students across Kenya 🇰🇪</p>

        {{-- Progress --}}
        <div class="flex gap-1.5 mb-2" aria-hidden="true">
            <template x-for="i in total" :key="i">
                <span class="h-1.5 flex-1 rounded-full transition-colors duration-300"
                      :class="i <= step ? 'bg-uni-gold' : 'bg-uni-teal/10'"></span>
            </template>
        </div>
        <p class="text-xs font-semibold text-uni-ink/50 mb-5 text-center">
            Step <span x-text="step"></span> of <span x-text="total"></span> — <span x-text="titles[step - 1]"></span>
        </p>

        <form method="POST" action="{{ route('register') }}" class="space-y-4"
              x-on:keydown.enter="if (step < total) { $event.preventDefault(); next(); }">
            @csrf

            {{-- Step 1: About you --}}
            <div x-show="step === 1" x-transition.opacity.duration.200ms class="space-y-4">
                <div>
                    <x-input-label for="name" value="Full name *" />
                    <x-text-input id="name" class="block mt-1 w-full rounded-xl" type="text" name="name" :value="old('name')" required autofocus placeholder="Jane Wanjiru" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="username" value="Username *" />
                    <x-text-input id="username" class="block mt-1 w-full rounded-xl" type="text" name="username" :value="old('username')" required placeholder="janew" />
                    <p class="mt-1 text-xs text-uni-ink/50">This is how other students will find you.</p>
                    <x-input-error :messages="$errors->get('username')" class="mt-1" />
                </div>
            </div>

            {{-- Step 2: Contact --}}
            <div x-show="step === 2" x-transition.opacity.duration.200ms class="space-y-4">
                <div>
                    <x-input-label for="email" value="Email *" />
                    <x-text-input id="email" class="block mt-1 w-full rounded-xl" type="email" name="email" :value="old('email')" required placeholder="you@student.ac.ke" />
                    <x-input-error :messages="$errors->get('email')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="phone" value="Phone (optional)" />
                    <x-text-input id="phone" class="block mt-1 w-full rounded-xl" type="tel" name="phone" :value="old('phone')" placeholder="07XX XXX XXX" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                </div>
            </div>

            {{-- Step 3: Studies --}}
            <div x-show="step === 3" x-transition.opacity.duration.200ms class="space-y-4">
                <div>
                    <x-input-label for="university_id" value="University *" />
                    <select id="university_id" name="university_id" required class="block mt-1 w-full rounded-xl border-gray-300 text-sm">
                        <option value="">Choose your university</option>
                        @foreach($universities as $u)<option value="{{ $u->id }}" @selected(old('university_id')==$u->id)>{{ $u->name }}</option>@endforeach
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
                        <x-text-input id="course" class="block mt-1 w-full rounded-xl" type="text" name="course" :value="old('course')" required placeholder="BSc Computer Science" />
                        <x-input-error :messages="$errors->get('course')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="year_of_study" value="Year *" />
                        <select id="year_of_study" name="year_of_study" required class="block mt-1 w-full rounded-xl border-gray-300 text-sm">
                            @for($y=1;$y<=7;$y++)<option value="{{ $y }}" @selected(old('year_of_study')==$y)>Y{{ $y }}</option>@endfor
                        </select>
                    </div>
                </div>
            </div>

            {{-- Step 4: Where you're from --}}
            <div x-show="step === 4" x-transition.opacity.duration.200ms class="space-y-4">
                <div>
                    <x-input-label for="county_id" value="Home county *" />
                    <select id="county_id" name="county_id" required class="block mt-1 w-full rounded-xl border-gray-300 text-sm">
                        <option value="">County</option>
                        @foreach($counties as $c)<option value="{{ $c->id }}" @selected(old('county_id')==$c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                    <x-input-error :messages="$errors->get('county_id')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="gender" value="Gender (optional)" />
                    <select id="gender" name="gender" class="block mt-1 w-full rounded-xl border-gray-300 text-sm">
                        <option value="">—</option><option @selected(old('gender')==='female')>Female</option><option @selected(old('gender')==='male')>Male</option><option value="prefer not to say" @selected(old('gender')==='prefer not to say')>Rather not say</option>
                    </select>
                </div>
            </div>

            {{-- Step 5: Secure the account --}}
            <div x-show="step === 5" x-transition.opacity.duration.200ms class="space-y-4">
                <div>
                    <x-input-label for="password" value="Password *" />
                    <x-text-input id="password" class="block mt-1 w-full rounded-xl" type="password" name="password" required autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('password')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="password_confirmation" value="Confirm password *" />
                    <x-text-input id="password_confirmation" class="block mt-1 w-full rounded-xl" type="password" name="password_confirmation" required />
                </div>
                <label class="flex items-start gap-2 text-xs text-uni-ink/70">
                    <input type="checkbox" name="terms" value="1" required class="mt-0.5 rounded text-uni-teal">
                    <span>I agree to the Terms of Use and consent to my data being processed per the Kenya Data Protection Act.</span>
                </label>
                <x-input-error :messages="$errors->get('terms')" class="mt-1" />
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
                    Create my account 🎓
                </button>
            </div>
            <p class="text-center text-sm text-uni-ink/60">Already on UniLife? <a href="{{ route('login') }}" class="font-bold text-uni-teal hover:underline">Log in</a></p>
        </form>
    </div>
    <x-google-button />

    <script>
        function regWizard(initStep) {
            return {
                step: initStep || 1,
                total: 5,
                titles: ['About you', 'How we reach you', 'Your studies', 'Where you\u2019re from', 'Lock it in'],
                currentStepEl() { return this.$root.querySelectorAll('form > div[x-show]')[this.step - 1]; },
                next() {
                    const el = this.currentStepEl();
                    const bad = el ? [...el.querySelectorAll('input, select')].find(c => !c.checkValidity()) : null;
                    if (bad) { bad.reportValidity(); return; }
                    if (this.step < this.total) { this.step++; this.focusFirst(); }
                },
                prev() { if (this.step > 1) { this.step--; this.focusFirst(); } },
                focusFirst() {
                    this.$nextTick(() => this.currentStepEl()?.querySelector('input, select')?.focus());
                },
            };
        }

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
        @if(old('campus_id')) campSel.value = {{ old('campus_id') }}; @endif
    </script>
</x-guest-layout>
