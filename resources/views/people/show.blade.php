<x-app-layout>
    <x-slot:title>{{ $person->name }}</x-slot:title>
    <div class="max-w-3xl">
        <div class="bg-uni-cream text-uni-ink rounded-2xl overflow-hidden shadow-lg">
            <div class="h-32 md:h-44 bg-gradient-to-r from-uni-teallight to-uni-teal relative">
                @if($person->cover_photo)<img src="{{ Storage::url($person->cover_photo) }}" class="w-full h-full object-cover">@endif
            </div>
            <div class="px-5 pb-5 -mt-10 relative">
                <div class="flex items-end gap-4">
                    <div class="w-24 h-24 rounded-2xl bg-uni-teal text-uni-gold border-4 border-uni-cream flex items-center justify-center text-2xl font-extrabold overflow-hidden shrink-0">
                        @if($person->avatar)<img src="{{ Storage::url($person->avatar) }}" class="w-full h-full object-cover">@else{{ $person->initials() }}@endif
                    </div>
                    <div class="pb-1 flex-1">
                        <h1 class="text-xl md:text-2xl font-extrabold leading-tight">{{ $person->name }} @if($person->is_verified)<span class="text-uni-golddark" title="Verified">✓</span>@endif</h1>
                        <div class="text-sm text-uni-ink/60">{{ $person->username ? '@'.$person->username : '' }}</div>
                    </div>
                </div>
                <div class="mt-4 space-y-1 text-sm text-uni-ink/75">
                    @if($person->university)<div>🏛️ {{ $person->university->name }}{{ $person->campus ? ' · '.$person->campus->name : '' }}</div>@endif
                    @if($person->course)<div>🎓 {{ $person->course }}{{ $person->year_of_study ? ' · Year '.$person->year_of_study : '' }}</div>@endif
                    @if($person->county)<div>📍 {{ $person->county->name }} County</div>@endif
                    @if($person->bio)<p class="pt-1">{{ $person->bio }}</p>@endif
                    @if($person->fun_fact)<div class="pt-1 italic">✨ Fun fact: {{ $person->fun_fact }}</div>@endif
                    @if($person->interests)<div class="pt-1">💛 {{ $person->interests }}</div>@endif
                </div>
                <div class="mt-4 flex items-center gap-5 text-sm">
                    <span><strong>{{ $person->followers_count }}</strong> followers</span>
                    <span><strong>{{ $person->following_count }}</strong> following</span>
                    @if($mutual)<span class="text-uni-ink/50">{{ $mutual }} mutual</span>@endif
                </div>
                @if($person->id !== auth()->id())
                    <div class="mt-4 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('people.follow', $person) }}">@csrf
                            <button class="px-5 py-2 rounded-full text-sm font-bold {{ $isFollowing ? 'bg-uni-teal text-uni-gold border border-uni-gold/40' : 'bg-uni-gold text-uni-tealdeep' }}">{{ $isFollowing ? 'Following' : 'Follow' }}</button>
                        </form>
                        <a href="{{ route('messages.to', $person->username ?: $person->id) }}" class="px-5 py-2 rounded-full text-sm font-semibold border border-uni-ink/20">Message</a>
                        <form method="POST" action="{{ route('people.block', $person) }}">@csrf
                            <button class="px-4 py-2 rounded-full text-sm font-semibold text-red-600 border border-red-200">{{ $hasBlocked ? 'Unblock' : 'Block' }}</button>
                        </form>
                    </div>
                    <form method="POST" action="{{ route('reports.store') }}" class="mt-3">@csrf
                        <input type="hidden" name="reportable_type" value="user"><input type="hidden" name="reportable_id" value="{{ $person->id }}"><input type="hidden" name="reason" value="Inappropriate behaviour">
                        <button class="text-xs text-uni-ink/40 hover:text-red-500 underline">Report user</button>
                    </form>
                @else
                    <div class="mt-4 flex gap-2">
                        <a href="{{ route('profile.edit') }}" class="px-5 py-2 rounded-full text-sm font-bold bg-uni-gold text-uni-tealdeep">Edit profile</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="px-5 py-2 rounded-full text-sm font-semibold border border-uni-ink/20">Log out</button></form>
                    </div>
                @endif
            </div>
        </div>

        @if($events->count())
            <h2 class="font-extrabold mt-6 mb-3">Their events</h2>
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach($events as $e)
                    <a href="{{ route('events.show', $e) }}" class="bg-uni-cream text-uni-ink rounded-2xl p-4 hover:shadow-lg transition">
                        <div class="font-bold">{{ $e->title }}</div>
                        <div class="text-xs text-uni-ink/60 mt-1">{{ $e->starts_at->format('D, j M · g:i A') }} · {{ $e->venue }}</div>
                    </a>
                @endforeach
            </div>
        @endif

        @if($listings->count())
            <h2 class="font-extrabold mt-6 mb-3">Selling</h2>
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach($listings as $l)
                    <a href="{{ route('listings.show', $l) }}" class="bg-uni-cream text-uni-ink rounded-2xl p-4 hover:shadow-lg transition">
                        <div class="font-bold">{{ $l->title }}</div>
                        <div class="text-sm text-uni-golddark font-bold mt-1">KSh {{ number_format($l->price) }}</div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>
