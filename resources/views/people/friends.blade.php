<x-app-layout>
    <x-slot:title>Friends</x-slot:title>
    <h1 class="text-2xl font-extrabold text-white tracking-tight mb-4">Friends <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>

    <div class="flex overflow-x-auto max-w-full bg-white/5 border border-white/10 rounded-full p-1 mb-5 gap-1">
        <a href="{{ route('people.index') }}" class="shrink-0 whitespace-nowrap px-4 py-1.5 rounded-full text-sm font-bold transition text-white/60 hover:text-white">Find People</a>
        <a href="{{ route('friends.index') }}" class="shrink-0 whitespace-nowrap px-4 py-1.5 rounded-full text-sm font-bold transition bg-uni-gold text-uni-tealdeep shadow-sm">Friends</a>
    </div>

    <div class="grid gap-3 md:grid-cols-2">
        @forelse($friends as $f)
            <div class="uni-reveal group bg-uni-cream text-uni-ink rounded-[20px] p-4 flex items-start gap-3 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:shadow-[0_14px_30px_rgba(0,43,37,0.45)] hover:-translate-y-1 transition-all duration-300" style="--i:{{ $loop->index % 8 }}">
                <a href="{{ route('people.show', $f->username ?: $f->id) }}" class="w-14 h-14 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center font-bold text-lg shrink-0 overflow-hidden ring-2 ring-uni-gold/40 ring-offset-2 ring-offset-uni-cream transition-all duration-300 group-hover:scale-105 group-hover:ring-uni-gold">
                    @if($f->avatar)<img src="{{ Storage::url($f->avatar) }}" class="w-full h-full object-cover">@else{{ $f->initials() }}@endif
                </a>
                <div class="flex-1 min-w-0">
                    <a href="{{ route('people.show', $f->username ?: $f->id) }}" class="font-extrabold hover:text-uni-teal transition-colors">{{ $f->name }}</a>
                    @if($f->is_verified)<span class="text-uni-golddark" title="Verified student">✓</span>@endif
                    <div class="text-xs text-uni-ink/70 mt-0.5">🎓 {{ $f->course }}{{ $f->year_of_study ? ' · Year '.$f->year_of_study : '' }}</div>
                    @if($f->university)<div class="text-xs text-uni-ink/70">🏛️ {{ $f->university->displayName() }}</div>@endif
                    @if($f->fun_fact)<div class="text-xs text-uni-ink/70 mt-1 italic">"{{ Str::limit($f->fun_fact, 60) }}"</div>@endif
                </div>
                <div class="flex flex-col gap-2 shrink-0">
                    <a href="{{ route('messages.to', $f->username ?: $f->id) }}" class="px-4 py-1.5 rounded-full text-sm font-bold text-center bg-uni-teal text-uni-gold hover:bg-uni-tealdeep transition-colors">Message</a>
                    <form method="POST" action="{{ route('people.follow', $f) }}">
                        @csrf
                        <button class="px-4 py-1.5 rounded-full text-sm font-bold w-full bg-uni-teal/10 text-uni-teal border border-uni-teal/30 hover:bg-uni-teal hover:text-white transition-colors">Following</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-span-2 uni-bob text-center py-16 text-white/60">
                <svg class="w-16 h-16 mx-auto mb-3 text-uni-gold/40" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                <p class="text-lg font-semibold">No friends yet</p>
                <p class="text-sm mt-1 mb-4">Follow students you meet to keep them here.</p>
                <a href="{{ route('people.index') }}" class="inline-block bg-uni-gold text-uni-tealdeep font-bold px-5 py-2 rounded-full text-sm hover:bg-uni-golddark transition">Find people</a>
            </div>
        @endforelse
    </div>
    <div class="mt-6">{{ $friends->links() }}</div>
</x-app-layout>
