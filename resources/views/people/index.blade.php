<x-app-layout>
    <x-slot:title>Find People</x-slot:title>
    <h1 class="text-2xl font-extrabold mb-4">Find People <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>

    <form method="GET" class="mb-5">
        <div class="flex gap-2 mb-2">
            <input type="text" name="q" value="{{ $filters['search'] }}" placeholder="Search students…"
                   class="flex-1 bg-uni-cream text-uni-ink rounded-full px-4 py-2.5 text-sm placeholder-uni-ink/50 border-0 focus:ring-2 focus:ring-uni-gold">
            <button class="bg-uni-gold text-uni-tealdeep font-bold px-5 rounded-full text-sm">Search</button>
        </div>
        <div class="flex flex-wrap gap-2">
            <select name="university_id" onchange="this.form.submit()" class="bg-uni-cream text-uni-ink rounded-full px-3 py-1.5 text-xs border-0">
                <option value="">All universities</option>
                @foreach($universities as $u)<option value="{{ $u->id }}" @selected($filters['universityId']==$u->id)>{{ $u->short_name ?: $u->name }}</option>@endforeach
            </select>
            <select name="county_id" onchange="this.form.submit()" class="bg-uni-cream text-uni-ink rounded-full px-3 py-1.5 text-xs border-0">
                <option value="">All counties</option>
                @foreach($counties as $c)<option value="{{ $c->id }}" @selected($filters['countyId']==$c->id)>{{ $c->name }}</option>@endforeach
            </select>
            <input type="text" name="course" value="{{ $filters['course'] }}" placeholder="Course" class="bg-uni-cream text-uni-ink rounded-full px-3 py-1.5 text-xs border-0 w-32">
            <select name="year" onchange="this.form.submit()" class="bg-uni-cream text-uni-ink rounded-full px-3 py-1.5 text-xs border-0">
                <option value="">Any year</option>
                @for($y=1;$y<=6;$y++)<option value="{{ $y }}" @selected($filters['year']==$y)>Year {{ $y }}</option>@endfor
            </select>
            <select name="scope" onchange="this.form.submit()" class="bg-uni-cream text-uni-ink rounded-full px-3 py-1.5 text-xs border-0">
                <option value="campus" @selected($filters['scope']==='campus')>My campus</option>
                <option value="all" @selected($filters['scope']==='all')>All universities</option>
            </select>
        </div>
    </form>

    @if($friends->isNotEmpty() && ! $filters['search'])
        <h2 class="text-sm font-bold text-uni-gold uppercase tracking-wide mb-2">Friends</h2>
        <div class="flex gap-3 overflow-x-auto pb-3 mb-6 -mx-1 px-1 snap-x">
            @foreach($friends as $f)
                <div class="snap-start shrink-0 w-36 bg-uni-cream text-uni-ink rounded-2xl p-3 text-center">
                    <a href="{{ route('people.show', $f->username ?: $f->id) }}" class="block w-14 h-14 mx-auto rounded-full bg-uni-teal text-uni-gold flex items-center justify-center font-bold overflow-hidden">
                        @if($f->avatar)<img src="{{ Storage::url($f->avatar) }}" class="w-full h-full object-cover">@else{{ $f->initials() }}@endif
                    </a>
                    <a href="{{ route('people.show', $f->username ?: $f->id) }}" class="block font-bold text-sm mt-2 truncate">{{ $f->name }}</a>
                    <div class="text-[11px] text-uni-ink/60 truncate">{{ $f->university?->short_name ?: $f->university?->name }}</div>
                    <a href="{{ route('messages.to', $f->username ?: $f->id) }}" class="mt-2 inline-block bg-uni-teal text-uni-gold text-xs font-bold px-4 py-1.5 rounded-full hover:bg-uni-teallight transition">Message</a>
                </div>
            @endforeach
        </div>
    @endif

    @if($suggestions->count() && ! $filters['search'])
        <h2 class="text-sm font-bold text-uni-gold uppercase tracking-wide mb-2">People you may know</h2>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3 mb-6">
            @foreach($suggestions as $s)
                <div class="bg-uni-cream text-uni-ink rounded-2xl p-3 flex items-center gap-3">
                    <a href="{{ route('people.show', $s->username ?: $s->id) }}" class="w-11 h-11 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center font-bold shrink-0 overflow-hidden">@if($s->avatar)<img src="{{ Storage::url($s->avatar) }}" class="w-full h-full object-cover">@else{{ $s->initials() }}@endif</a>
                    <div class="min-w-0">
                        <a href="{{ route('people.show', $s->username ?: $s->id) }}" class="font-bold text-sm truncate block">{{ $s->name }}</a>
                        <div class="text-[11px] text-uni-ink/60 truncate">{{ $s->course }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="grid gap-3 md:grid-cols-2">
        @forelse($people as $p)
            <div class="bg-uni-cream text-uni-ink rounded-2xl p-4 flex items-start gap-3">
                <a href="{{ route('people.show', $p->username ?: $p->id) }}" class="w-14 h-14 rounded-2xl bg-uni-teal text-uni-gold flex items-center justify-center font-bold text-lg shrink-0 overflow-hidden">
                    @if($p->avatar)<img src="{{ Storage::url($p->avatar) }}" class="w-full h-full object-cover">@else{{ $p->initials() }}@endif
                </a>
                <div class="flex-1 min-w-0">
                    <a href="{{ route('people.show', $p->username ?: $p->id) }}" class="font-extrabold hover:text-uni-teal">{{ $p->name }}</a>
                    @if($p->is_verified)<span class="text-uni-golddark" title="Verified student">✓</span>@endif
                    <div class="text-xs text-uni-ink/60 mt-0.5">🎓 {{ $p->course }}{{ $p->year_of_study ? ' · Year '.$p->year_of_study : '' }}</div>
                    @if($p->university)<div class="text-xs text-uni-ink/60">🏛️ {{ $p->university->displayName() }}</div>@endif
                    @if($p->fun_fact)<div class="text-xs text-uni-ink/70 mt-1 italic">"{{ Str::limit($p->fun_fact, 60) }}"</div>@endif
                </div>
                <form method="POST" action="{{ route('people.follow', $p) }}">
                    @csrf
                    <button class="px-4 py-1.5 rounded-full text-sm font-bold shrink-0 transition {{ $followingIds->has($p->id) ? 'bg-uni-teal text-uni-gold border border-uni-gold/40' : 'bg-uni-gold text-uni-tealdeep hover:bg-uni-golddark' }}">
                        {{ $followingIds->has($p->id) ? 'Following' : 'Follow' }}
                    </button>
                </form>
            </div>
        @empty
            <div class="col-span-2 text-center py-16 text-white/60">
                <p class="text-lg font-semibold">No students found</p>
                <p class="text-sm mt-1 mb-4">{{ $filters['scope'] === 'campus' ? 'Nobody else at your campus matches yet.' : 'Try widening your filters.' }}</p>
                @if($filters['scope'] === 'campus')
                    <a href="{{ request()->fullUrlWithQuery(['scope' => 'all']) }}" class="inline-block bg-uni-gold text-uni-tealdeep font-bold px-5 py-2 rounded-full text-sm hover:bg-uni-golddark transition">See all universities</a>
                @endif
            </div>
        @endforelse
    </div>
    <div class="mt-6">{{ $people->links() }}</div>
</x-app-layout>
