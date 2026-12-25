<x-app-layout>
    <x-slot:title>Search</x-slot:title>
    <h1 class="text-2xl font-extrabold text-white tracking-tight mb-4">Search <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>

    <form method="GET" action="{{ route('search') }}" class="mb-6">
        <div class="flex gap-2">
            <input type="search" name="q" value="{{ $q }}" placeholder="Search people, events, items, study materials…" autofocus
                   class="flex-1 min-w-0 bg-uni-cream text-uni-ink rounded-full px-4 py-2.5 text-sm placeholder-uni-ink/50 border-0 focus:ring-2 focus:ring-uni-gold">
            <button class="shrink-0 bg-uni-gold text-uni-tealdeep font-bold px-5 rounded-full text-sm">Search</button>
        </div>
    </form>

    @if(mb_strlen($q) < 2)
        <p class="text-white/60 text-sm">Type at least 2 characters to search across UniLife.</p>
    @else
        @php $total = $events->count() + $people->count() + $listings->count() + $groups->count() + $questions->count(); @endphp
        @if(! $total)
            <div class="text-center py-16 text-white/60">
                <p class="text-lg font-semibold">No results for “{{ $q }}”</p>
                <p class="text-sm mt-1">Try a different spelling or fewer words.</p>
            </div>
        @endif

        @if($events->count())
            <h2 class="text-sm font-bold text-uni-gold uppercase tracking-wide mb-2">Events</h2>
            <div class="grid gap-3 mb-6">
                @foreach($events as $event)
                    <a href="{{ route('events.show', $event) }}" class="uni-reveal block bg-uni-cream text-uni-ink rounded-[20px] p-4 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:-translate-y-1 hover:shadow-[0_14px_30px_rgba(0,43,37,0.45)] transition-all duration-300">
                        <div class="font-extrabold">{{ $event->title }}</div>
                        <div class="text-xs text-uni-ink/70 mt-1">{{ $event->starts_at->format('D, j M Y · g:i A') }} · {{ $event->venue }}@if($event->university) · {{ $event->university->displayName() }}@endif</div>
                    </a>
                @endforeach
            </div>
        @endif

        @if($people->count())
            <h2 class="text-sm font-bold text-uni-gold uppercase tracking-wide mb-2">People</h2>
            <div class="grid gap-3 sm:grid-cols-2 mb-6">
                @foreach($people as $person)
                    <a href="{{ route('people.show', $person->username ?: $person->id) }}" class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-3 flex items-center gap-3 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:-translate-y-1 transition-all duration-300">
                        <span class="w-11 h-11 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center font-bold shrink-0 overflow-hidden">
                            @if($person->avatar)<img src="{{ Storage::url($person->avatar) }}" class="w-full h-full object-cover" alt="">@else{{ $person->initials() }}@endif
                        </span>
                        <span class="min-w-0">
                            <span class="font-extrabold text-sm truncate block">{{ $person->name }}</span>
                            <span class="text-xs text-uni-ink/70 truncate block">{{ $person->course }}@if($person->university) · {{ $person->university->displayName() }}@endif</span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif

        @if($listings->count())
            <h2 class="text-sm font-bold text-uni-gold uppercase tracking-wide mb-2">Marketplace</h2>
            <div class="grid gap-3 mb-6">
                @foreach($listings as $listing)
                    <a href="{{ route('listings.show', $listing) }}" class="uni-reveal flex items-center gap-3 bg-uni-cream text-uni-ink rounded-[20px] p-3 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:-translate-y-1 transition-all duration-300">
                        <span class="flex-1 min-w-0">
                            <span class="font-extrabold truncate block">{{ $listing->title }}</span>
                            <span class="text-xs text-uni-ink/70 truncate block">{{ $listing->seller?->name ?? 'Student' }}@if($listing->university) · {{ $listing->university->displayName() }}@endif</span>
                        </span>
                        <span class="shrink-0 bg-uni-gold text-uni-tealdeep font-black text-xs px-3 py-1 rounded-full">KSh {{ number_format($listing->price) }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        @if($groups->count())
            <h2 class="text-sm font-bold text-uni-gold uppercase tracking-wide mb-2">Study groups</h2>
            <div class="grid gap-3 mb-6">
                @foreach($groups as $group)
                    <a href="{{ route('study.index', ['tab' => 'groups', 'q' => $group->name]) }}" class="uni-reveal block bg-uni-cream text-uni-ink rounded-[20px] p-4 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:-translate-y-1 transition-all duration-300">
                        <div class="font-extrabold">{{ $group->name }}</div>
                        <div class="text-xs text-uni-ink/70 mt-1">{{ $group->course }}@if($group->university) · {{ $group->university->displayName() }}@endif · {{ $group->members_count }} members</div>
                    </a>
                @endforeach
            </div>
        @endif

        @if($questions->count())
            <h2 class="text-sm font-bold text-uni-gold uppercase tracking-wide mb-2">Study Q&amp;A</h2>
            <div class="grid gap-3 mb-6">
                @foreach($questions as $question)
                    <a href="{{ route('study.questions.show', $question) }}" class="uni-reveal block bg-uni-cream text-uni-ink rounded-[20px] p-4 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:-translate-y-1 transition-all duration-300">
                        <div class="font-extrabold">{{ $question->title }}</div>
                        <div class="text-xs text-uni-ink/70 mt-1">{{ $question->author->name }} · {{ $question->answers_count }} answers · {{ $question->created_at->diffForHumans() }}</div>
                    </a>
                @endforeach
            </div>
        @endif
    @endif
</x-app-layout>
