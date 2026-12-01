<x-app-layout>
    <x-slot:title>Attendees — {{ $event->title }}</x-slot:title>
    <a href="{{ route('events.show', $event) }}" class="text-sm text-uni-gold hover:underline">← Back to event</a>
    <h1 class="text-2xl font-extrabold mt-2 mb-5">Attendees — {{ $event->title }} <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>
    <div class="bg-uni-cream text-uni-ink rounded-2xl divide-y divide-uni-ink/10">
        @forelse($event->attendees as $a)
            <div class="flex items-center gap-3 p-4">
                <span class="w-10 h-10 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center text-xs font-bold overflow-hidden">@if($a->avatar)<img src="{{ Storage::url($a->avatar) }}" class="w-full h-full object-cover">@else{{ $a->initials() }}@endif</span>
                <div class="flex-1">
                    <a href="{{ route('people.show', $a->username ?: $a->id) }}" class="font-bold hover:underline">{{ $a->name }}</a>
                    <div class="text-xs text-uni-ink/60">{{ $a->university?->displayName() }} · {{ $a->course }}</div>
                </div>
                <a href="{{ route('messages.to', $a->username ?: $a->id) }}" class="text-xs font-semibold text-uni-teal border border-uni-teal/30 rounded-full px-3 py-1.5">Message</a>
            </div>
        @empty
            <p class="p-6 text-center text-uni-ink/50">No attendees yet.</p>
        @endforelse
    </div>
</x-app-layout>
