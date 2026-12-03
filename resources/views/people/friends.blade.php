<x-app-layout>
    <x-slot:title>Friends</x-slot:title>
    <h1 class="text-2xl font-extrabold mb-4">Friends <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>

    <div class="flex gap-2 mb-5">
        <a href="{{ route('people.index') }}" class="px-4 py-1.5 rounded-full text-sm font-semibold bg-white/10 text-white/70 hover:text-white transition">Find People</a>
        <a href="{{ route('friends.index') }}" class="px-4 py-1.5 rounded-full text-sm font-semibold bg-uni-gold text-uni-tealdeep">Friends</a>
    </div>

    <div class="grid gap-3 md:grid-cols-2">
        @forelse($friends as $f)
            <div class="bg-uni-cream text-uni-ink rounded-2xl p-4 flex items-start gap-3">
                <a href="{{ route('people.show', $f->username ?: $f->id) }}" class="w-14 h-14 rounded-2xl bg-uni-teal text-uni-gold flex items-center justify-center font-bold text-lg shrink-0 overflow-hidden">
                    @if($f->avatar)<img src="{{ Storage::url($f->avatar) }}" class="w-full h-full object-cover">@else{{ $f->initials() }}@endif
                </a>
                <div class="flex-1 min-w-0">
                    <a href="{{ route('people.show', $f->username ?: $f->id) }}" class="font-extrabold hover:text-uni-teal">{{ $f->name }}</a>
                    @if($f->is_verified)<span class="text-uni-golddark" title="Verified student">✓</span>@endif
                    <div class="text-xs text-uni-ink/60 mt-0.5">🎓 {{ $f->course }}{{ $f->year_of_study ? ' · Year '.$f->year_of_study : '' }}</div>
                    @if($f->university)<div class="text-xs text-uni-ink/60">🏛️ {{ $f->university->displayName() }}</div>@endif
                    @if($f->fun_fact)<div class="text-xs text-uni-ink/70 mt-1 italic">"{{ Str::limit($f->fun_fact, 60) }}"</div>@endif
                </div>
                <div class="flex flex-col gap-2 shrink-0">
                    <a href="{{ route('messages.to', $f->username ?: $f->id) }}" class="px-4 py-1.5 rounded-full text-sm font-bold text-center bg-uni-teal text-uni-gold hover:bg-uni-teallight transition">Message</a>
                    <form method="POST" action="{{ route('people.follow', $f) }}">
                        @csrf
                        <button class="px-4 py-1.5 rounded-full text-sm font-bold w-full bg-uni-teal text-uni-gold border border-uni-gold/40 hover:bg-uni-teallight transition">Following</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-span-2 text-center py-16 text-white/60">
                <p class="text-lg font-semibold">No friends yet</p>
                <p class="text-sm mt-1 mb-4">Follow students you meet to keep them here.</p>
                <a href="{{ route('people.index') }}" class="inline-block bg-uni-gold text-uni-tealdeep font-bold px-5 py-2 rounded-full text-sm hover:bg-uni-golddark transition">Find people</a>
            </div>
        @endforelse
    </div>
    <div class="mt-6">{{ $friends->links() }}</div>
</x-app-layout>
