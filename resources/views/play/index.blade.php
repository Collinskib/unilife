<x-app-layout>
    <x-slot:title>Make your play</x-slot:title>

    <div class="mb-6">
        <h1 class="text-2xl font-extrabold">Make your play <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>
        <p class="text-sm text-white/60 mt-2">Your weekend itinerary — events you've added with 🎯, in order.</p>
    </div>

    @if($days->isEmpty())
        <div class="bg-uni-cream text-uni-ink rounded-2xl p-10 text-center">
            <div class="text-4xl mb-3">🎯</div>
            <p class="font-extrabold text-lg">No plays planned yet</p>
            <p class="text-sm text-uni-ink/60 mt-1">Browse events and tap 🎯 "Add to play" to build your weekend.</p>
            <a href="{{ route('events.index') }}" class="inline-block mt-4 bg-uni-gold text-uni-tealdeep font-bold px-6 py-2 rounded-full text-sm">Browse events</a>
        </div>
    @else
        <div class="space-y-6">
            @foreach($days as $day => $dayEvents)
                <div>
                    <h2 class="font-extrabold text-uni-gold mb-2">{{ $day }}</h2>
                    <div class="space-y-2">
                        @foreach($dayEvents as $i => $e)
                            <div class="bg-uni-cream text-uni-ink rounded-2xl p-4 flex items-center gap-4 shadow-lg">
                                <div class="w-9 h-9 rounded-full bg-uni-teal text-uni-gold font-extrabold flex items-center justify-center shrink-0">{{ $i + 1 }}</div>
                                <div class="flex-1 min-w-0">
                                    <a href="{{ route('events.show', $e) }}" class="font-bold text-sm hover:text-uni-teal">{{ $e->title }}</a>
                                    <div class="text-xs text-uni-ink/60 mt-0.5">
                                        {{ $e->starts_at->format('g:i A') }} · {{ $e->venue }}@if($e->venuePlace) · <a href="{{ route('venues.show', $e->venuePlace) }}" class="text-uni-teal hover:underline">{{ $e->venuePlace->name }}</a>@endif
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('events.play', $e) }}">@csrf
                                    <button class="text-xs font-bold text-red-600 border border-red-200 rounded-full px-3 py-1 hover:bg-red-50" title="Remove from play">Remove</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-6">
            <a href="{{ route('events.index') }}" class="text-sm font-bold text-uni-teal hover:underline">+ Add more events to your play</a>
        </div>
    @endif
</x-app-layout>
