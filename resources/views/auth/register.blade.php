<x-guest-layout>
    <h1 class="text-xl font-extrabold text-center">Join UniLife</h1>
    <p class="text-sm text-uni-ink/60 text-center mb-5">Connect with students across Kenya 🇰🇪</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf
        <div>
            <x-input-label for="name" value="Full name *" />
            <x-text-input id="name" class="block mt-1 w-full rounded-xl" type="text" name="name" :value="old('name')" required autofocus placeholder="Jane Wanjiru" />
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>
        <div>
            <x-input-label for="username" value="Username *" />
            <x-text-input id="username" class="block mt-1 w-full rounded-xl" type="text" name="username" :value="old('username')" required placeholder="janew" />
            <x-input-error :messages="$errors->get('username')" class="mt-1" />
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <x-input-label for="email" value="Email *" />
                <x-text-input id="email" class="block mt-1 w-full rounded-xl" type="email" name="email" :value="old('email')" required placeholder="you@student.ac.ke" />
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="phone" value="Phone" />
                <x-text-input id="phone" class="block mt-1 w-full rounded-xl" type="tel" name="phone" :value="old('phone')" placeholder="07XX XXX XXX" />
                <x-input-error :messages="$errors->get('phone')" class="mt-1" />
            </div>
        </div>
        <div>
            <x-input-label for="university_id" value="University *" />
            <select id="university_id" name="university_id" required class="block mt-1 w-full rounded-xl border-gray-300 text-sm">
                <option value="">Choose your university</option>
                @foreach($universities as $u)<option value="{{ $u->id }}" @selected(old('university_id')==$u->id)>{{ $u->name }}</option>@endforeach
            </select>
            <x-input-error :messages="$errors->get('university_id')" class="mt-1" />
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <x-input-label for="campus_id" value="Campus" />
                <select id="campus_id" name="campus_id" class="block mt-1 w-full rounded-xl border-gray-300 text-sm">
                    <option value="">Main / select later</option>
                </select>
            </div>
            <div>
                <x-input-label for="county_id" value="Home county *" />
                <select id="county_id" name="county_id" required class="block mt-1 w-full rounded-xl border-gray-300 text-sm">
                    <option value="">County</option>
                    @foreach($counties as $c)<option value="{{ $c->id }}" @selected(old('county_id')==$c->id)>{{ $c->name }}</option>@endforeach
                </select>
                <x-input-error :messages="$errors->get('county_id')" class="mt-1" />
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <x-input-label for="course" value="Course *" />
                <x-text-input id="course" class="block mt-1 w-full rounded-xl" type="text" name="course" :value="old('course')" required placeholder="BSc Computer Science" />
                <x-input-error :messages="$errors->get('course')" class="mt-1" />
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <x-input-label for="year_of_study" value="Year *" />
                    <select id="year_of_study" name="year_of_study" required class="block mt-1 w-full rounded-xl border-gray-300 text-sm">
                        @for($y=1;$y<=7;$y++)<option value="{{ $y }}" @selected(old('year_of_study')==$y)>Y{{ $y }}</option>@endfor
                    </select>
                </div>
                <div>
                    <x-input-label for="gender" value="Gender" />
                    <select id="gender" name="gender" class="block mt-1 w-full rounded-xl border-gray-300 text-sm">
                        <option value="">—</option><option @selected(old('gender')==='female')>Female</option><option @selected(old('gender')==='male')>Male</option><option value="prefer not to say" @selected(old('gender')==='prefer not to say')>Rather not say</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <x-input-label for="password" value="Password *" />
                <x-text-input id="password" class="block mt-1 w-full rounded-xl" type="password" name="password" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="password_confirmation" value="Confirm *" />
                <x-text-input id="password_confirmation" class="block mt-1 w-full rounded-xl" type="password" name="password_confirmation" required />
            </div>
        </div>
        <label class="flex items-start gap-2 text-xs text-uni-ink/70">
            <input type="checkbox" name="terms" value="1" required class="mt-0.5 rounded text-uni-teal">
            <span>I agree to the Terms of Use and consent to my data being processed per the Kenya Data Protection Act.</span>
        </label>
        <x-input-error :messages="$errors->get('terms')" class="mt-1" />
        <button class="w-full bg-uni-gold hover:bg-uni-golddark text-uni-tealdeep font-extrabold py-3 rounded-full transition">Create my account</button>
        <p class="text-center text-sm text-uni-ink/60">Already on UniLife? <a href="{{ route('login') }}" class="font-bold text-uni-teal hover:underline">Log in</a></p>
    </form>
    <x-google-button />
    <script>
        const campuses = @json($universities->mapWithKeys(fn($u) => [$u->id => $u->campuses->map(fn($c) => ['id' => $c->id, 'name' => $c->name])]));
        const uniSel = document.getElementById('university_id');
        const campSel = document.getElementById('campus_id');
        uniSel.addEventListener('change', () => {
            campSel.innerHTML = '<option value="">Main / select later</option>';
            (campuses[uniSel.value] || []).forEach(c => campSel.add(new Option(c.name, c.id)));
        });
        uniSel.dispatchEvent(new Event('change'));
        @if(old('campus_id')) campSel.value = {{ old('campus_id') }}; @endif
    </script>
</x-guest-layout>
