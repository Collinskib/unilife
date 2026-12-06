<x-app-layout>
    <x-slot:title>Edit Profile</x-slot:title>
    <div class="max-w-2xl space-y-5">
        <h1 class="text-2xl font-extrabold text-white tracking-tight">Edit Profile <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>

        <div class="bg-uni-cream text-uni-ink rounded-[20px] p-5 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
            <h2 class="font-extrabold mb-3">Photos</h2>
            <form method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                @method('PATCH')
                <div class="flex items-center gap-4">
                    <label for="avatarFile" class="relative w-16 h-16 rounded-2xl bg-uni-teal text-uni-gold flex items-center justify-center font-bold overflow-visible shrink-0 cursor-pointer" title="Change profile photo">
                        <span class="w-16 h-16 rounded-2xl overflow-hidden flex items-center justify-center">@if($user->avatar)<img src="{{ Storage::url($user->avatar) }}" class="w-full h-full object-cover">@else{{ $user->initials() }}@endif</span>
                        <span class="absolute -bottom-1.5 -right-1.5 w-6 h-6 rounded-full bg-uni-gold text-uni-tealdeep flex items-center justify-center shadow">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Z"/></svg>
                        </span>
                    </label>
                    <img id="avprev" class="hidden w-16 h-16 rounded-2xl object-cover shrink-0" alt="">
                    <div class="flex-1"><label for="avatarFile" class="text-sm font-bold cursor-pointer">Profile photo <span class="text-uni-teal font-semibold">· tap the pencil to change</span></label><input id="avatarFile" type="file" name="avatar" accept="image/*" class="hidden" data-preview="#avprev" data-crop="1"></div>
                </div>
                <div><label class="text-sm font-bold">Cover photo</label><img id="covprev" class="hidden w-full h-32 rounded-xl object-cover mt-2" alt=""><input type="file" name="cover_photo" accept="image/*" class="block mt-1 text-sm w-full" data-preview="#covprev"></div>
                <button class="bg-uni-teal text-white font-bold px-5 py-2 rounded-full text-sm">Upload photos</button>
            </form>
        </div>

        <div class="bg-uni-cream text-uni-ink rounded-[20px] p-5 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
            <h2 class="font-extrabold mb-3">Details</h2>
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf @method('PATCH')
                <div class="grid sm:grid-cols-2 gap-3">
                    <div><label class="text-sm font-bold">Full name *</label><input name="name" value="{{ old('name', $user->name) }}" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm"></div>
                    <div><label class="text-sm font-bold">Username *</label><input name="username" value="{{ old('username', $user->username) }}" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm"></div>
                    <div><label class="text-sm font-bold">Email *</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm"></div>
                    <div><label class="text-sm font-bold">Phone</label><input name="phone" value="{{ old('phone', $user->phone) }}" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm"></div>
                    <div><label class="text-sm font-bold">University *</label>
                        <select name="university_id" id="p_uni" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm">
                            @foreach($universities as $u)<option value="{{ $u->id }}" @selected(old('university_id', $user->university_id)==$u->id)>{{ $u->name }}</option>@endforeach
                        </select>
                    </div>
                    <div><label class="text-sm font-bold">Campus</label><select name="campus_id" id="p_campus" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm"><option value="">—</option></select></div>
                    <div><label class="text-sm font-bold">Home county *</label>
                        <select name="county_id" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm">
                            @foreach($counties as $c)<option value="{{ $c->id }}" @selected(old('county_id', $user->county_id)==$c->id)>{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div><label class="text-sm font-bold">Course *</label><input name="course" value="{{ old('course', $user->course) }}" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm"></div>
                    <div><label class="text-sm font-bold">Year of study *</label>
                        <select name="year_of_study" required class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm">@for($y=1;$y<=7;$y++)<option value="{{ $y }}" @selected(old('year_of_study', $user->year_of_study)==$y)>Year {{ $y }}</option>@endfor</select>
                    </div>
                    <div><label class="text-sm font-bold">Gender</label>
                        <select name="gender" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm">
                            <option value="">—</option><option value="female" @selected(old('gender', $user->gender)==='female')>Female</option><option value="male" @selected(old('gender', $user->gender)==='male')>Male</option><option value="prefer not to say" @selected(old('gender', $user->gender)==='prefer not to say')>Rather not say</option>
                        </select>
                    </div>
                </div>
                <div><label class="text-sm font-bold">Bio</label><textarea name="bio" rows="3" maxlength="500" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm" placeholder="Tell students a bit about you…">{{ old('bio', $user->bio) }}</textarea></div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div><label class="text-sm font-bold">Fun fact</label><input name="fun_fact" value="{{ old('fun_fact', $user->fun_fact) }}" maxlength="160" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm" placeholder="I can solve a Rubik's cube…"></div>
                    <div><label class="text-sm font-bold">Interests</label><input name="interests" value="{{ old('interests', $user->interests) }}" maxlength="300" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm" placeholder="Football, coding, amapiano…"></div>
                </div>
                <div><label class="text-sm font-bold">Profile visibility</label>
                    <select name="profile_visibility" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm">
                        <option value="public" @selected(old('profile_visibility', $user->profile_visibility)==='public')>Public — all UniLife students</option>
                        <option value="university" @selected(old('profile_visibility', $user->profile_visibility)==='university')>My university only</option>
                        <option value="private" @selected(old('profile_visibility', $user->profile_visibility)==='private')>Private — followers only</option>
                    </select>
                </div>
                <button class="bg-uni-gold text-uni-tealdeep font-bold px-6 py-2.5 rounded-full text-sm">Save profile</button>
            </form>
        </div>

        <div class="bg-uni-cream text-uni-ink rounded-[20px] p-5 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
            <h2 class="font-extrabold mb-3">{{ $user->password ? 'Change password' : 'Set a password' }}</h2>
            @unless($user->password)<p class="text-xs text-uni-ink/60 mb-3">You signed up with Google — set a password if you also want to log in with email.</p>@endunless
            <form method="POST" action="{{ route('password.update') }}" class="space-y-3">
                @csrf @method('PUT')
                @if($user->password)<input type="password" name="current_password" placeholder="Current password" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm">@endif
                <input type="password" name="password" placeholder="New password" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm">
                <input type="password" name="password_confirmation" placeholder="Confirm new password" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm">
                <x-input-error :messages="$errors->updatePassword->all()" class="mt-1" />
                <button class="bg-uni-teal text-white font-bold px-5 py-2 rounded-full text-sm">{{ $user->password ? 'Update password' : 'Set password' }}</button>
            </form>
        </div>

        <div class="bg-uni-cream text-uni-ink rounded-[20px] p-5 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
            <h2 class="font-extrabold mb-1 text-red-600">Delete account</h2>
            <p class="text-xs text-uni-ink/60 mb-3">This permanently removes your account and data, per the Kenya Data Protection Act.</p>
            <form method="POST" action="{{ route('profile.destroy') }}" onsubmit="return confirm('Delete your account permanently?')">
                @csrf @method('DELETE')
                @if($user->password)
                    <input type="password" name="password" placeholder="Confirm with your password" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm mb-2">
                @else
                    <input type="email" name="confirm_email" placeholder="Type {{ $user->email }} to confirm" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm mb-2">
                @endif
                <x-input-error :messages="$errors->userDeletion->all()" class="mb-2" />
                <button class="bg-red-600 text-white font-bold px-5 py-2 rounded-full text-sm">Delete my account</button>
            </form>
        </div>
    </div>
    <script>
        const pCampuses = @json($universities->mapWithKeys(fn($u) => [$u->id => $u->campuses->map(fn($c) => ['id' => $c->id, 'name' => $c->name])]));
        const pUni = document.getElementById('p_uni'), pCamp = document.getElementById('p_campus');
        function fillCampus() {
            pCamp.innerHTML = '<option value="">—</option>';
            (pCampuses[pUni.value] || []).forEach(c => pCamp.add(new Option(c.name, c.id)));
            pCamp.value = '{{ old('campus_id', $user->campus_id) }}';
        }
        pUni.addEventListener('change', fillCampus); fillCampus();
    </script>

    <script>
        // Thumbnail preview for file inputs marked data-preview="#id".
        document.querySelectorAll('input[type=file][data-preview]').forEach(function (inp) {
            var img = document.querySelector(inp.dataset.preview);
            if (!img) return;
            inp.addEventListener('change', function () {
                if (inp.dataset.done) { inp.dataset.done = ''; return; }
                if (!inp.files || !inp.files[0]) { img.hidden = true; return; }
                img.src = URL.createObjectURL(inp.files[0]);
                img.hidden = false;
            });
        });
    </script>
    @include('partials.cropper')

</x-app-layout>
