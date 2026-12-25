<x-guest-layout :wide="true" title="Create your account">
    @php
        $stepFields = [
            1 => ['name', 'email', 'password', 'password_confirmation', 'terms'],
            2 => ['university_id', 'campus_id', 'county_id'],
            3 => ['avatar'],
            4 => ['course', 'year_of_study', 'gender', 'phone', 'bio'],
        ];
        $initStep = 1;
        foreach ($stepFields as $s => $fields) {
            if (collect($fields)->contains(fn($f) => $errors->has($f))) { $initStep = $s; break; }
        }
        $titles = ['Account', 'Campus', 'Photo', 'Bio'];
    @endphp

    <div class="signup-shell" x-data="formWizard({{ $initStep }}, 4, @js($titles))">
        {{-- Brand panel (desktop) --}}
        <aside class="signup-brand">
            <a href="/" class="signup-logo"><span>UniLife</span></a>
        </aside>

        {{-- Wizard --}}
        <main class="signup-main">
            <div class="signup-topline">
                <span>Step <span x-text="step"></span> of <span x-text="total"></span> · <span x-text="titles[step - 1]"></span></span>
                <span>Already have an account? <a href="{{ route('login') }}" class="signup-login-btn">Log in</a></span>
            </div>

            {{-- Stepper --}}
            <div class="signup-stepper" aria-label="Registration progress">
                <template x-for="(t, i) in titles" :key="i">
                    <div class="signup-step" :class="{ 'is-active': step === i + 1, 'is-done': step > i + 1 }">
                        <div class="signup-bubble" x-text="step > i + 1 ? '✓' : i + 1"></div>
                        <div class="signup-step-label" x-text="t"></div>
                    </div>
                </template>
            </div>

            <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" class="signup-content"
                  x-on:keydown.enter="if (step < total && $event.target.tagName !== 'TEXTAREA') { $event.preventDefault(); next(); }"
                  x-on:mousedown="guardSelectPress($event)"
                  x-on:click="openSelect($event)">
                @csrf

                {{-- Step 1: Account --}}
                <div x-show="step === 1" tabindex="-1" x-transition.opacity.duration.200ms class="signup-panel">
                    <div class="signup-eyebrow">Let's get started</div>
                    <h2 class="signup-heading">Create your account</h2>
                    <p class="signup-sub">Set up your UniLife login details. You can complete your campus profile in the next steps.</p>
                    <div class="signup-grid">
                        <div class="signup-field">
                            <label for="name">Full name *</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" placeholder="e.g. Jane Wanjiru" class="signup-input">
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        </div>
                        <div class="signup-field">
                            <label for="email">Email address *</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="you@student.ac.ke" class="signup-input">
                            <x-input-error :messages="$errors->get('email')" class="mt-1" />
                        </div>
                        <div class="signup-field">
                            <label for="password">Password *</label>
                            <div class="signup-passwrap">
                                <input id="password" name="password" type="password" required autocomplete="new-password" placeholder="Create a password" class="signup-input">
                                <button type="button" class="signup-toggle" id="pwToggle">Show</button>
                            </div>
                            <small>Use at least 8 characters.</small>
                            <div class="pw-meter" id="pwMeter">
                                <span></span><span></span><span></span><span></span>
                                <em id="pwLabel"></em>
                            </div>
                            <x-input-error :messages="$errors->get('password')" class="mt-1" />
                        </div>
                        <div class="signup-field">
                            <label for="password_confirmation">Confirm password *</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="signup-input">
                        </div>
                        <label class="signup-terms">
                            <input type="checkbox" name="terms" value="1" required>
                            <span>I agree to the <a href="{{ route('terms') }}" target="_blank" rel="noopener">Terms of Use</a> and <a href="{{ route('privacy') }}" target="_blank" rel="noopener">Privacy Policy</a>, and consent to my data being processed per the Kenya Data Protection Act.</span>
                        </label>
                        <x-input-error :messages="$errors->get('terms')" class="mt-1" />
                        <label class="signup-terms">
                            <input type="checkbox" name="age_confirmation" value="1" required>
                            <span>I confirm that I am 18 years of age or older.</span>
                        </label>
                        <x-input-error :messages="$errors->get('age_confirmation')" class="mt-1" />
                    </div>
                </div>

                {{-- Step 2: Campus --}}
                <div x-show="step === 2" tabindex="-1" x-transition.opacity.duration.200ms class="signup-panel">
                    <div class="signup-eyebrow">Make it your campus</div>
                    <h2 class="signup-heading">Find your campus</h2>
                    <p class="signup-sub">Choose your university and county so we can help you discover the right campus community.</p>
                    <div class="signup-grid">
                        <div class="signup-field">
                            <label for="university_id">University / Institution *</label>
                            <select id="university_id" name="university_id" required class="signup-input">
                                <option value="">Select your institution</option>
                                @foreach($universities as $u)<option value="{{ $u->id }}" @selected(old('university_id')==$u->id)>{{ $u->name }}</option>@endforeach
                            </select>
                            <x-input-error :messages="$errors->get('university_id')" class="mt-1" />
                        </div>
                        <div class="signup-field">
                            <label for="campus_id">Campus</label>
                            <select id="campus_id" name="campus_id" disabled class="signup-input">
                                <option value="">Pick a university first</option>
                            </select>
                            <x-input-error :messages="$errors->get('campus_id')" class="mt-1" />
                        </div>
                        <div class="signup-field">
                            <label for="county_id">County *</label>
                            <select id="county_id" name="county_id" required class="signup-input">
                                <option value="">Select your county</option>
                                @foreach($counties as $c)<option value="{{ $c->id }}" @selected(old('county_id')==$c->id)>{{ $c->name }}</option>@endforeach
                            </select>
                            <x-input-error :messages="$errors->get('county_id')" class="mt-1" />
                        </div>
                    </div>
                </div>

                {{-- Step 3: Photo --}}
                <div x-show="step === 3" tabindex="-1" x-transition.opacity.duration.200ms class="signup-panel">
                    <div class="signup-eyebrow">Put a face to your name</div>
                    <h2 class="signup-heading">Add a profile photo</h2>
                    <p class="signup-sub">Upload a clear photo so other students can recognise you. You can skip this and add one later.</p>
                    <div class="signup-photo">
                        <div class="signup-avatar" id="avatarPrev">
                            <span id="avatarInitial">{{ Str::upper(Str::substr(old('name', ''), 0, 1)) ?: '?' }}</span>
                            <img id="avatarImg" alt="" hidden>
                            <div class="signup-gridlines" id="avatarGrid" hidden><i></i><i></i><i></i><i></i></div>
                        </div>
                        <div class="signup-zoom">
                            <span>Zoom</span>
                            <span>−</span>
                            <input type="range" id="avatarZoom" min="1" max="2" step="0.05" value="1" aria-label="Photo zoom">
                            <span>＋</span>
                        </div>
                        <label class="signup-upload">
                            ＋ Choose a photo
                            <input id="avatar" type="file" name="avatar" accept="image/*" hidden>
                        </label>
                        <div class="signup-hint">JPG or PNG · Drag to reposition · You can change your photo later</div>
                        <x-input-error :messages="$errors->get('avatar')" class="mt-1" />
                    </div>
                </div>

                {{-- Step 4: Bio --}}
                <div x-show="step === 4" tabindex="-1" x-transition.opacity.duration.200ms class="signup-panel">
                    <div class="signup-eyebrow">A little about you</div>
                    <h2 class="signup-heading">Tell us about yourself</h2>
                    <p class="signup-sub">Add a few details to help people with similar interests find and connect with you.</p>
                    <div class="signup-grid">
                        <div class="signup-field">
                            <label for="course">Course of study *</label>
                            <input id="course" name="course" type="text" value="{{ old('course') }}" required placeholder="e.g. BSc Computer Science" class="signup-input">
                            <x-input-error :messages="$errors->get('course')" class="mt-1" />
                        </div>
                        <div class="signup-field">
                            <label for="year_of_study">Year of study *</label>
                            <select id="year_of_study" name="year_of_study" required class="signup-input">
                                <option value="">Select your year</option>
                                @for($y=1;$y<=7;$y++)<option value="{{ $y }}" @selected(old('year_of_study')==$y)>Year {{ $y }}</option>@endfor
                            </select>
                            <x-input-error :messages="$errors->get('year_of_study')" class="mt-1" />
                        </div>
                        <div class="signup-field">
                            <label for="gender">Gender (optional)</label>
                            <select id="gender" name="gender" class="signup-input">
                                <option value="">—</option>
                                <option value="female" @selected(old('gender')==='female')>Female</option>
                                <option value="male" @selected(old('gender')==='male')>Male</option>
                                <option value="prefer not to say" @selected(old('gender')==='prefer not to say')>Rather not say</option>
                            </select>
                        </div>
                        <div class="signup-field">
                            <label for="phone">Phone (optional)</label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" placeholder="07XX XXX XXX" class="signup-input">
                            <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                        </div>
                        <div class="signup-field">
                            <label for="bio">Short bio</label>
                            <textarea id="bio" name="bio" maxlength="220" rows="4" placeholder="Tell us about your interests, what you study, or what you enjoy doing on campus..." class="signup-input signup-textarea">{{ old('bio') }}</textarea>
                            <small><span id="bioCount">{{ mb_strlen(old('bio', '')) }}</span>/220 characters</small>
                        </div>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="signup-actions">
                    <button type="button" class="signup-btn signup-btn-secondary" x-show="step > 1" x-on:click="prev()">Back</button>
                    <button type="button" class="signup-btn signup-btn-primary" x-show="step < total" x-on:click="next()">Continue</button>
                    <button type="submit" class="signup-btn signup-btn-primary" x-show="step === total">Finish profile</button>
                </div>
                <x-google-button />
                <x-apple-button />
            </form>
        </main>
    </div>

    <style>
        body{background:linear-gradient(120deg,#0b3d3a,#00564b 35%,#087565 65%,#0e5f52);background-size:220% 220%;animation:signupBg 14s ease-in-out infinite}
        @keyframes signupBg{0%,100%{background-position:0% 40%}50%{background-position:100% 60%}}
        .signup-shell{width:min(620px,100%);margin:0 auto;background:#fffdf6;border-radius:26px;overflow:hidden;box-shadow:0 24px 70px rgba(9,46,40,.19);display:flex;flex-direction:column;color:#102b28}
        .signup-brand{background:linear-gradient(120deg,#0b3d3a,#00564b 60%,#087565);color:#fff;padding:20px 36px;display:flex;align-items:center;justify-content:center;position:relative;overflow:hidden}
        .signup-brand:after{content:"";position:absolute;width:280px;height:280px;border:1px solid #ffffff20;border-radius:50%;bottom:-160px;right:-80px;box-shadow:0 0 0 30px #ffffff08,0 0 0 65px #ffffff06}
        .signup-brand > *{position:relative;z-index:1}
        .signup-logo{display:flex;align-items:center;gap:12px;font-weight:850;font-size:26px;letter-spacing:-1px;color:#fff;text-decoration:none;flex-shrink:0}
        .signup-main{padding:24px clamp(18px,4vw,36px) 22px;display:flex;flex-direction:column;min-width:0}
        .signup-topline{display:flex;justify-content:space-between;align-items:center;width:100%;margin:0 auto 20px;color:#637773;font-size:13px;flex-wrap:wrap;gap:8px}
        .signup-topline a.signup-login-btn{display:inline-block;background:#00564b;color:#fff;font-weight:800;font-size:12px;padding:8px 18px;border-radius:11px;text-decoration:none;transition:.18s;box-shadow:0 3px 8px rgba(0,86,75,.2)}
        .signup-topline a.signup-login-btn:hover{background:#0b3d3a;transform:translateY(-1px)}
        .signup-stepper{display:flex;align-items:flex-start;margin:0 0 26px;position:relative}
        .signup-step{flex:1;position:relative;text-align:center;z-index:1}
        .signup-step:not(:last-child):after{content:"";position:absolute;left:calc(50% + 20px);right:calc(-50% + 20px);height:3px;top:17px;background:#d8e2dd;z-index:-1;transition:background .3s ease}
        .signup-step.is-done:not(:last-child):after{background:#087565}
        .signup-bubble{height:36px;width:36px;margin:0 auto 8px;border:2px solid #a8bbb4;background:#fff;border-radius:50%;display:grid;place-items:center;color:#64766f;font-size:14px;font-weight:800;transition:all .25s ease}
        .signup-step.is-active .signup-bubble{transform:scale(1.12)}
        .signup-step.is-active .signup-bubble,.signup-step.is-done .signup-bubble{background:#00564b;border-color:#00564b;color:#fff}
        .signup-step.is-active .signup-bubble{box-shadow:0 0 0 5px rgba(8,117,101,.13)}
        .signup-step-label{font-size:12px;font-weight:750;color:#7a8984;transition:color .25s ease}
        .signup-step.is-active .signup-step-label,.signup-step.is-done .signup-step-label{color:#0b3d3a}
        .signup-content{width:100%;flex:1;display:flex;flex-direction:column}
        .signup-panel{animation:signupIn .22s ease}
        @keyframes signupIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
        .signup-eyebrow{color:#087565;font-size:12px;font-weight:850;letter-spacing:1.3px;text-transform:uppercase;margin-bottom:9px}
        .signup-heading{font-size:clamp(22px,3vw,26px);line-height:1.15;letter-spacing:-1px;margin:0 0 8px;color:#102d28;font-weight:850}
        .signup-sub{color:#637773;font-size:14px;line-height:1.5;margin:0 0 18px}
        .signup-grid{display:grid;gap:13px}
        .signup-field{display:grid;gap:7px}
        .signup-field label{font-size:13px;font-weight:750;color:#24423b}
        .signup-field small{font-size:11px;color:#637773}
        .signup-input{width:100%;border:1.5px solid #cbd8d3;border-radius:11px;background:#fff;padding:11px 13px;font:inherit;font-size:15px;color:#102b28;outline:none;transition:.18s}
        .signup-input:focus{border-color:#087565;box-shadow:0 0 0 3px rgba(8,117,101,.09)}
        .signup-textarea{resize:vertical;min-height:88px;line-height:1.5}
        .signup-passwrap{position:relative}
        .signup-passwrap .signup-input{padding-right:56px}
        .signup-toggle{position:absolute;right:10px;top:50%;transform:translateY(-50%);border:0;background:transparent;color:#087565;font-weight:750;cursor:pointer;padding:7px}
        .pw-meter{display:flex;gap:5px;align-items:center;margin-top:8px}
        .pw-meter span{flex:1;height:5px;border-radius:99px;background:rgba(0,0,0,.08);transition:background .25s}
        .pw-meter em{font-style:normal;font-size:11px;font-weight:800;margin-left:4px;min-width:44px}
        .signup-photo{display:grid;justify-items:center;text-align:center;padding:8px 0 4px}
        .signup-avatar{width:150px;height:150px;border-radius:50%;border:4px solid #f5bd00;background:linear-gradient(135deg,#dcebe3,#b4d2c3);overflow:hidden;position:relative;display:grid;place-items:center;color:#0b3d3a;font-size:44px;font-weight:800;touch-action:none;user-select:none}
        .signup-avatar img{width:100%;height:100%;object-fit:cover;transform-origin:center;cursor:grab}
        .signup-avatar.dragging img{cursor:grabbing}
        .signup-gridlines{position:absolute;inset:0;border-radius:50%;overflow:hidden;pointer-events:none;opacity:.5}
        .signup-gridlines i{position:absolute;background:rgba(255,255,255,.9)}
        .signup-gridlines i:nth-child(1),.signup-gridlines i:nth-child(2){top:0;bottom:0;width:1px}
        .signup-gridlines i:nth-child(1){left:33.333%}.signup-gridlines i:nth-child(2){left:66.666%}
        .signup-gridlines i:nth-child(3),.signup-gridlines i:nth-child(4){left:0;right:0;height:1px}
        .signup-gridlines i:nth-child(3){top:33.333%}.signup-gridlines i:nth-child(4){top:66.666%}
        .signup-zoom{width:min(300px,100%);display:flex;align-items:center;gap:12px;margin:14px auto 10px;font-size:13px;color:#637773}
        .signup-zoom input{flex:1;accent-color:#087565}
        .signup-upload{display:inline-flex;align-items:center;gap:8px;color:#00564b;font-weight:800;text-decoration:underline;cursor:pointer;padding:8px}
        .signup-hint{font-size:12px;color:#637773;margin-top:7px}
        .signup-terms{display:flex;gap:10px;align-items:flex-start;font-size:13px;color:#24423b;cursor:pointer}
        .signup-terms a{color:#00564b;font-weight:750}
        .signup-terms input{margin-top:3px;accent-color:#087565}
        .signup-actions{display:flex;gap:12px;margin-top:auto;padding-top:22px}
        .signup-btn{border:0;border-radius:11px;padding:14px 20px;font:inherit;font-weight:800;font-size:15px;cursor:pointer;transition:.18s}
        .signup-btn-primary{background:#00564b;color:#fff;flex:1;box-shadow:0 5px 12px rgba(0,86,75,.13)}
        .signup-btn-primary:hover{background:#0b3d3a;transform:translateY(-1px)}
        .signup-btn-secondary{background:#edf3ef;color:#0b3d3a;border:1px solid #d5e1da;min-width:100px}
        @media(min-width:861px){.signup-shell{zoom:.85}}
        @media(max-width:860px){
            .signup-shell{border-radius:0;min-height:100vh}
            .signup-brand{padding:16px 20px}
            .signup-main{padding:22px 18px 24px}
            .signup-step-label{font-size:11px}.signup-bubble{width:32px;height:32px}
            .signup-input{font-size:16px}
            .signup-step:not(:last-child):after{top:15px;left:calc(50% + 18px);right:calc(-50% + 18px)}
            .signup-avatar{width:160px;height:160px}
        }
        @media(max-width:380px){.signup-main{padding-left:14px;padding-right:14px}.signup-step-label{font-size:10px}.signup-bubble{width:29px;height:29px}}
    </style>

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
        @if(old('campus_id')) campSel.value = {{ old('campus_id') }}; @endif

        // Password show/hide
        const pw = document.getElementById('password'), pwT = document.getElementById('pwToggle');
        pwT.addEventListener('click', () => {
            const show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            pwT.textContent = show ? 'Hide' : 'Show';
        });

        // Password strength meter
        const meter = document.getElementById('pwMeter'), pwLabel = document.getElementById('pwLabel');
        const bars = meter.querySelectorAll('span');
        function scorePw(v) {
            let s = 0;
            if (v.length >= 8) s++;
            if (v.length >= 12) s++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
            if (/\d/.test(v) && /[^a-zA-Z0-9]/.test(v)) s++;
            return Math.min(s, 4);
        }
        const labels = ['', 'Weak', 'Fair', 'Good', 'Strong'];
        const colors = ['', '#ef4444', '#f59e0b', '#84cc16', '#22c55e'];
        function paintMeter() {
            const s = scorePw(pw.value);
            meter.dataset.level = s;
            bars.forEach((b, i) => { b.style.background = i < s ? colors[s] : 'rgba(0,0,0,.08)'; });
            pwLabel.textContent = pw.value ? labels[s] : '';
            pwLabel.style.color = colors[s] || 'inherit';
        }
        pw.addEventListener('input', paintMeter); paintMeter();

        // Avatar preview + zoom + drag-to-pan. The <img> is a 150px square with
        // object-fit:cover, so at zoom z the overflow past the circle on each
        // side is 75*(z-1)px — that's the pan clamp.
        const av = document.getElementById('avatar'), prev = document.getElementById('avatarPrev'),
              img = document.getElementById('avatarImg'), ini = document.getElementById('avatarInitial'),
              grid = document.getElementById('avatarGrid'), zoom = document.getElementById('avatarZoom');
        let z = 1, pan = { x: 0, y: 0 }, drag = null;
        const maxPan = () => 75 * (z - 1);
        function applyTransform() {
            if (img.hidden) return;
            const m = maxPan();
            pan.x = Math.max(-m, Math.min(m, pan.x));
            pan.y = Math.max(-m, Math.min(m, pan.y));
            img.style.transform = `translate(${pan.x}px, ${pan.y}px) scale(${z})`;
        }
        av.addEventListener('change', () => {
            if (!av.files || !av.files[0]) return;
            img.src = URL.createObjectURL(av.files[0]);
            img.hidden = false; ini.hidden = true; grid.hidden = false;
            z = 1; pan = { x: 0, y: 0 }; zoom.value = 1;
            img.onload = applyTransform;
        });
        zoom.addEventListener('input', () => { z = parseFloat(zoom.value); applyTransform(); });
        prev.addEventListener('pointerdown', (e) => {
            if (img.hidden || maxPan() <= 0) return;
            drag = { x: e.clientX, y: e.clientY };
            prev.classList.add('dragging');
            prev.setPointerCapture(e.pointerId);
        });
        prev.addEventListener('pointermove', (e) => {
            if (!drag) return;
            pan.x += e.clientX - drag.x; pan.y += e.clientY - drag.y;
            drag = { x: e.clientX, y: e.clientY };
            applyTransform();
        });
        ['pointerup', 'pointercancel'].forEach(ev => prev.addEventListener(ev, () => {
            drag = null; prev.classList.remove('dragging');
        }));

        // Bio counter
        const bio = document.getElementById('bio'), bc = document.getElementById('bioCount');
        bio.addEventListener('input', () => bc.textContent = bio.value.length);
    </script>
</x-guest-layout>
