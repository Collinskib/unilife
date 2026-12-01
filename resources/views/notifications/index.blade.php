<x-app-layout>
    <x-slot:title>Notifications</x-slot:title>
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-extrabold">Notifications <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>
        <form method="POST" action="{{ route('notifications.read') }}">@csrf<button class="text-xs text-uni-gold font-semibold underline">Mark all read</button></form>
    </div>
    <div class="bg-uni-cream text-uni-ink rounded-2xl divide-y divide-uni-ink/10">
        @forelse($notifications as $n)
            <a href="{{ $n->data['url'] ?? '#' }}" class="flex gap-3 p-4 {{ $n->read_at ? 'opacity-60' : '' }} hover:bg-white transition">
                <span class="w-9 h-9 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center shrink-0">🔔</span>
                <div class="flex-1">
                    <div class="font-bold text-sm">{{ $n->data['title'] ?? 'Notification' }}</div>
                    <div class="text-sm text-uni-ink/70">{{ $n->data['body'] ?? '' }}</div>
                    <div class="text-[11px] text-uni-ink/50 mt-0.5">{{ $n->created_at->diffForHumans() }}</div>
                </div>
                @unless($n->read_at)<span class="w-2 h-2 rounded-full bg-uni-gold mt-2"></span>@endunless
            </a>
        @empty
            <div class="p-10 text-center text-uni-ink/50">No notifications yet.</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
</x-app-layout>
