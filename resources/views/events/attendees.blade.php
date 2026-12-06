<x-app-layout>
    <x-slot:title>Attendees — {{ $event->title }}</x-slot:title>
    <a href="{{ route('events.show', $event) }}" class="text-sm text-uni-gold hover:underline">← Back to event</a>
    <h1 class="text-2xl font-extrabold text-white tracking-tight mt-2 mb-5">Attendees — {{ $event->title }} <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>
    <div class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] divide-y divide-uni-ink/10 overflow-hidden">
        @forelse($event->attendees as $a)
            <div class="flex items-center gap-3 p-4 hover:bg-white transition-colors">
                <span class="w-10 h-10 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center text-xs font-bold overflow-hidden ring-2 ring-uni-gold/30 ring-offset-1 ring-offset-uni-cream shrink-0">@if($a->avatar)<img src="{{ Storage::url($a->avatar) }}" class="w-full h-full object-cover">@else{{ $a->initials() }}@endif</span>
                <div class="flex-1 min-w-0">
                    <a href="{{ route('people.show', $a->username ?: $a->id) }}" class="font-bold hover:text-uni-teal transition-colors">{{ $a->name }}</a>
                    <div class="text-xs text-uni-ink/60">{{ $a->university?->displayName() }} · {{ $a->course }}</div>
                </div>
                <a href="{{ route('messages.to', $a->username ?: $a->id) }}" class="text-xs font-bold text-uni-teal border-[1.5px] border-uni-teal/30 rounded-full px-3.5 py-1.5 hover:bg-uni-teal hover:text-white transition-colors shrink-0">Message</a>
            </div>
        @empty
            <p class="p-8 text-center text-uni-ink/50">No attendees yet.</p>
        @endforelse
    </div>
</x-app-layout>
