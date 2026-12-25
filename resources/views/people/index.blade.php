<x-app-layout>
    <x-slot:title>Find People</x-slot:title>
    @php $hasFilters = $filters['search'] || $filters['universityId'] || $filters['countyId'] || $filters['course'] || $filters['year'] || $filters['scope'] !== 'all'; @endphp
    <h1 class="text-2xl font-extrabold mb-4">Find People <span class="block w-12 h-1.5 bg-uni-gold rounded-full mt-1.5 shadow-[0_0_12px_rgba(245,184,0,0.4)] uni-draw"></span></h1>

    <div class="flex overflow-x-auto max-w-full items-center gap-1 bg-white/5 border border-white/10 rounded-full p-1 mb-5">
        <a href="{{ route('people.index') }}" class="shrink-0 whitespace-nowrap px-5 py-1.5 rounded-full text-sm font-bold bg-uni-gold text-uni-tealdeep shadow-sm">Find People</a>
        <a href="{{ route('friends.index') }}" class="shrink-0 whitespace-nowrap px-5 py-1.5 rounded-full text-sm font-semibold text-white/60 hover:text-white transition">Friends</a>
    </div>

    <form method="GET" class="mb-5 {{ $hasFilters ? 'uni-filter-flash' : '' }}">
        <div class="flex flex-col sm:flex-row gap-2 mb-2">
            <div class="relative flex-1 uni-bloom rounded-full bg-white/5 border border-white/10 focus-within:border-uni-gold/60 transition">
                <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-white/40" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                <input type="text" name="q" value="{{ $filters['search'] }}" placeholder="Search students by name or username…"
                       class="w-full bg-transparent text-white placeholder-white/40 rounded-full pl-10 pr-4 py-2.5 text-sm border-0 focus:ring-0">
                <button class="absolute right-1.5 top-1/2 -translate-y-1/2 bg-uni-gold text-uni-tealdeep font-bold px-4 h-8 rounded-full text-xs hover:bg-uni-golddark transition active:scale-95">Search</button>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <select name="university_id" onchange="this.form.submit()" class="max-w-full bg-white/5 border border-white/10 rounded-full px-4 py-2 text-xs text-white/80 hover:border-uni-gold/50 focus:ring-1 focus:ring-uni-gold transition cursor-pointer">
                <option value="">All universities</option>
                @foreach($universities as $u)<option value="{{ $u->id }}" @selected($filters['universityId']==$u->id)>{{ $u->short_name ?: $u->name }}</option>@endforeach
            </select>
            <select name="county_id" onchange="this.form.submit()" class="max-w-full bg-white/5 border border-white/10 rounded-full px-4 py-2 text-xs text-white/80 hover:border-uni-gold/50 focus:ring-1 focus:ring-uni-gold transition cursor-pointer">
                <option value="">All counties</option>
                @foreach($counties as $c)<option value="{{ $c->id }}" @selected($filters['countyId']==$c->id)>{{ $c->name }}</option>@endforeach
            </select>
            <input type="text" name="course" value="{{ $filters['course'] }}" placeholder="Course" class="bg-white/5 border border-white/10 rounded-full px-4 py-2 text-xs text-white placeholder-white/40 w-32 hover:border-uni-gold/50 focus:ring-1 focus:ring-uni-gold transition">
            <select name="year" onchange="this.form.submit()" class="bg-white/5 border border-white/10 rounded-full px-4 py-2 text-xs text-white/80 hover:border-uni-gold/50 focus:ring-1 focus:ring-uni-gold transition cursor-pointer">
                <option value="">Any year</option>
                @for($y=1;$y<=6;$y++)<option value="{{ $y }}" @selected($filters['year']==$y)>Year {{ $y }}</option>@endfor
            </select>
            <select name="scope" onchange="this.form.submit()" class="max-w-full bg-white/5 border border-white/10 rounded-full px-4 py-2 text-xs text-white/80 hover:border-uni-gold/50 focus:ring-1 focus:ring-uni-gold transition cursor-pointer">
                <option value="campus" @selected($filters['scope']==='campus')>Show: my campus</option>
                <option value="all" @selected($filters['scope']==='all')>Show: everywhere</option>
            </select>
        </div>
    </form>

    @if($suggestions->count() && ! $filters['search'])
        <div class="flex items-end justify-between mb-2">
            <h2 class="text-sm font-bold text-uni-gold uppercase tracking-wide">People you may know</h2>
            <span class="text-[11px] text-white/40">same campus · shared events</span>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 mb-6">
            @foreach($suggestions as $s)
                <div class="uni-reveal group bg-uni-cream text-uni-ink rounded-[20px] p-3 flex flex-wrap items-center gap-3 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35),inset_0_1px_0_rgba(255,255,255,0.4)] hover:shadow-[0_16px_34px_rgba(0,43,37,0.5)] hover:-translate-y-1 transition-all duration-300 ease-out" style="--i:{{ $loop->index }}">
                    <a href="{{ route('people.show', $s->username ?: $s->id) }}" class="relative w-12 h-12 rounded-full bg-gradient-to-br from-uni-teal to-uni-tealdeep text-uni-gold flex items-center justify-center font-bold shrink-0 overflow-visible ring-2 ring-uni-gold/50 group-hover:ring-uni-gold group-hover:shadow-[0_0_15px_rgba(245,184,0,0.4)] transition-all duration-300">
                        <span class="w-full h-full rounded-full overflow-hidden flex items-center justify-center">@if($s->avatar)<img src="{{ Storage::url($s->avatar) }}" class="w-full h-full object-cover">@else{{ $s->initials() }}@endif</span>
                        @if($s->last_seen_at?->gt(now()->subMinutes(15)))<span class="uni-presence online"></span>@elseif($s->last_seen_at?->gt(now()->subDay()))<span class="uni-presence today"></span>@endif
                    </a>
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('people.show', $s->username ?: $s->id) }}" class="font-extrabold text-sm truncate block hover:text-uni-teal">{{ $s->name }}@if($s->is_verified) <span class="text-uni-golddark">✓</span>@endif <span class="text-[11px] font-bold text-uni-golddark uppercase tracking-widest">✨ Suggested</span></a>
                        @if($s->shared_events)
                            <div class="mt-1"><span class="inline-block bg-uni-teal/5 text-uni-teal/80 text-[10px] font-bold px-2 py-0.5 rounded-md border border-uni-teal/10">⚡ {{ $s->shared_events }} {{ Str::plural('event', $s->shared_events) }} in common</span></div>
                        @elseif($s->same_campus)
                            <div class="mt-1"><span class="inline-block bg-uni-teal/5 text-uni-teal/80 text-[10px] font-bold px-2 py-0.5 rounded-md border border-uni-teal/10">🎓 Same campus</span></div>
                        @endif
                        <div class="text-[11px] text-uni-ink/70 truncate mt-0.5">{{ $s->course }}</div>
                    </div>
                    <form method="POST" action="{{ route('people.follow', $s) }}" class="shrink-0">
                        @csrf
                        <button class="px-4 h-8 rounded-full text-xs font-extrabold transition active:scale-95 {{ $followingIds->has($s->id) ? 'bg-uni-teal text-uni-gold border border-uni-gold/50' : 'bg-uni-gold text-uni-tealdeep hover:bg-uni-golddark' }}">
                            {{ $followingIds->has($s->id) ? 'Following' : 'Follow ›' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif

    <div class="grid gap-3">
        @forelse($people as $p)
            <div class="uni-reveal uni-pickcard group relative bg-uni-cream text-uni-ink rounded-[20px] p-3 pr-4 flex flex-wrap items-center gap-3 sm:gap-4 min-h-[132px] ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35),inset_0_1px_0_rgba(255,255,255,0.4)] hover:shadow-[0_16px_34px_rgba(0,43,37,0.5)] hover:-translate-y-1 transition-all duration-300 ease-out" style="--i:{{ $loop->index % 12 }}" data-pid="{{ $p->id }}">
                <label class="shrink-0 cursor-pointer">
                    <input type="checkbox" class="uni-pick peer sr-only" data-pid="{{ $p->id }}">
                    <span class="block w-5 h-5 rounded-md border-2 border-uni-ink/20 bg-white/60 peer-checked:bg-uni-gold peer-checked:border-uni-gold transition flex items-center justify-center">
                        <svg class="w-3 h-3 text-uni-tealdeep opacity-0 peer-checked:opacity-100" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                    </span>
                </label>
                <a href="{{ route('people.show', $p->username ?: $p->id) }}" class="relative w-14 h-14 sm:w-20 sm:h-20 rounded-full bg-gradient-to-br from-uni-teal to-uni-tealdeep text-uni-gold flex items-center justify-center font-bold text-2xl shrink-0 overflow-visible ring-2 ring-uni-gold/40 ring-offset-2 ring-offset-uni-cream group-hover:scale-105 group-hover:ring-uni-gold group-hover:shadow-[0_0_15px_rgba(245,184,0,0.4)] transition-all duration-300">
                    <span class="w-full h-full rounded-full overflow-hidden flex items-center justify-center">
                        @if($p->avatar)<img src="{{ Storage::url($p->avatar) }}" class="w-full h-full object-cover">@else{{ $p->initials() }}@endif
                    </span>
                    @if($p->last_seen_at?->gt(now()->subMinutes(15)))<span class="uni-presence online"></span>@elseif($p->last_seen_at?->gt(now()->subDay()))<span class="uni-presence today"></span>@endif
                </a>
                <div class="flex-1 min-w-0">
                    <a href="{{ route('people.show', $p->username ?: $p->id) }}" class="font-extrabold text-[15px] leading-tight hover:text-uni-teal">{{ $p->name }}@if($p->is_verified) <span class="text-uni-golddark text-xs align-super" title="Verified student">✓</span>@endif</a>
                    <div class="text-xs text-uni-ink/70 font-semibold mt-0.5">🎓 {{ $p->course }}{{ $p->year_of_study ? ' · Year '.$p->year_of_study : '' }}</div>
                    @if($p->university)<div class="text-xs text-uni-ink/70 font-semibold">🏛️ {{ $p->university->displayName() }}</div>@endif
                    @if($p->shared_events || $p->same_campus)
                        <div class="flex flex-wrap gap-1.5 mt-1.5">
                            @if($p->shared_events)<span class="bg-uni-teal/5 text-uni-teal/70 text-[10px] font-bold px-2 py-0.5 rounded-md border border-uni-teal/10">⚡ {{ $p->shared_events }} {{ Str::plural('event', $p->shared_events) }}</span>@endif
                            @if($p->same_campus)<span class="bg-uni-teal/5 text-uni-teal/70 text-[10px] font-bold px-2 py-0.5 rounded-md border border-uni-teal/10">🎓 Same campus</span>@endif
                        </div>
                    @endif
                    @if($p->bio || $p->fun_fact)<div class="text-sm text-uni-ink/70 italic mt-1.5 truncate">"{{ Str::limit($p->bio ?: $p->fun_fact, 80) }}"</div>@endif
                </div>
                <div class="shrink-0 flex items-center gap-2 ml-auto">
                    <a href="{{ route('messages.to', $p->username ?: $p->id) }}" title="Message {{ $p->name }}" class="w-9 h-9 rounded-full border border-uni-teal/20 text-uni-teal hover:bg-uni-teal hover:text-white flex items-center justify-center transition active:scale-95">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm3.75 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm3.75 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM21 12c0 4.556-4.03 8.25-9 8.25a9.76 9.76 0 0 1-2.555-.337A5.97 5.97 0 0 1 5.41 20.97a5.97 5.97 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
                    </a>
                    <form method="POST" action="{{ route('people.follow', $p) }}">
                        @csrf
                        <button class="px-4 h-9 rounded-full text-xs font-extrabold transition active:scale-95 {{ $followingIds->has($p->id) ? 'bg-uni-teal text-uni-gold border border-uni-gold/50' : 'bg-uni-gold text-uni-tealdeep hover:bg-uni-golddark shadow-[0_4px_14px_rgba(245,184,0,0.25)]' }}">
                            {{ $followingIds->has($p->id) ? 'Following' : 'Follow ›' }}
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="text-center py-16 text-white/60">
                <svg class="uni-bob w-20 h-20 mx-auto mb-4 text-uni-gold/40" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24">
                    <circle cx="9" cy="8" r="3.5"/><path stroke-linecap="round" d="M3.5 20c.8-3.2 2.9-5 5.5-5s4.7 1.8 5.5 5M16 4.6a3.5 3.5 0 0 1 0 6.8M17.5 15.5c1.7.7 2.8 2.2 3.2 4.5"/>
                </svg>
                <p class="text-lg font-semibold">No students found</p>
                <p class="text-sm mt-1 mb-4">{{ $filters['scope'] === 'campus' ? 'Nobody else at your campus matches yet.' : 'Try widening your filters.' }}</p>
                @if($filters['scope'] === 'campus')
                    <a href="{{ request()->fullUrlWithQuery(['scope' => 'all']) }}" class="inline-block bg-uni-gold text-uni-tealdeep font-bold px-5 py-2 rounded-full text-sm hover:bg-uni-golddark transition">See all universities</a>
                @endif
            </div>
        @endforelse
    </div>
    <div class="mt-6">{{ $people->links() }}</div>

    <div id="uni-selectbar" class="hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-50 items-center gap-3 bg-uni-tealdeep/90 backdrop-blur border border-white/10 rounded-full pl-5 pr-2 py-2 shadow-2xl">
        <span id="uni-pickcount" class="text-sm font-bold text-white whitespace-nowrap">0 selected</span>
        <button id="uni-pickfollow" class="bg-uni-gold text-uni-tealdeep text-xs font-extrabold px-4 h-8 rounded-full hover:bg-uni-golddark transition active:scale-95 disabled:opacity-60">Follow all</button>
        <button id="uni-pickclear" class="w-8 h-8 rounded-full border border-white/15 text-white/60 hover:text-white hover:border-white/30 transition flex items-center justify-center" aria-label="Clear selection">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <script>
    (function(){
        var bar=document.getElementById('uni-selectbar');if(!bar)return;
        var checks=Array.prototype.slice.call(document.querySelectorAll('.uni-pick'));
        var count=document.getElementById('uni-pickcount');
        var meta=document.querySelector('meta[name="csrf-token"]');
        function refresh(){
            var sel=checks.filter(function(c){return c.checked});
            count.textContent=sel.length+' selected';
            bar.classList.toggle('hidden',sel.length===0);
            bar.classList.add('uni-pop');
        }
        checks.forEach(function(c){c.addEventListener('change',refresh)});
        document.getElementById('uni-pickclear').addEventListener('click',function(){
            checks.forEach(function(c){c.checked=false});refresh();
        });
        document.getElementById('uni-pickfollow').addEventListener('click',async function(){
            var btn=this;btn.disabled=true;btn.textContent='Following…';
            var ids=checks.filter(function(c){return c.checked}).map(function(c){return c.dataset.pid});
            for(var i=0;i<ids.length;i++){
                try{
                    await fetch('/people/'+ids[i]+'/follow',{
                        method:'POST',
                        headers:{'X-CSRF-TOKEN':meta?meta.content:'','Accept':'application/json','Content-Type':'application/json'},
                        body:'{}'
                    });
                }catch(e){}
            }
            if(window.uniToast)uniToast('Followed '+ids.length+' '+(ids.length===1?'person':'people')+' 🎉');
            setTimeout(function(){location.reload()},700);
        });
    })();
    </script>
</x-app-layout>
