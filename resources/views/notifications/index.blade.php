<x-app-layout>
    <x-slot:title>Notifications</x-slot:title>
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-extrabold text-white tracking-tight">Notifications <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>
        <form method="POST" action="{{ route('notifications.read') }}">@csrf<button class="text-xs text-uni-gold font-semibold underline hover:text-uni-golddark transition">Mark all read</button></form>
    </div>

    @php
        $iconMap = ['book' => '📚', 'calendar' => '📅', 'megaphone' => '📣', 'message' => '💬', 'users' => '👥', 'bell' => '🔔'];
        $groups = $notifications->groupBy(fn ($n) => $n->created_at->isToday() ? 'Today' : ($n->created_at->gte(now()->subWeek()) ? 'This week' : 'Older'))->sortKeysUsing(fn ($a, $b) => ['Today' => 0, 'This week' => 1, 'Older' => 2][$a] <=> ['Today' => 0, 'This week' => 1, 'Older' => 2][$b]);
    @endphp

    <div class="space-y-5">
        @forelse($groups as $label => $items)
            <div>
                <h2 class="text-[11px] font-extrabold uppercase tracking-widest text-white/40 mb-2">{{ $label }}</h2>
                <div class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] divide-y divide-uni-ink/10 overflow-hidden">
                    @foreach($items as $n)
                        @php $icon = $iconMap[$n->data['icon'] ?? 'bell'] ?? '🔔'; @endphp
                        <a href="{{ $n->data['url'] ?? '#' }}" class="flex gap-3 p-4 transition {{ $n->read_at ? 'opacity-60' : 'hover:bg-white' }}">
                            <span class="w-10 h-10 rounded-2xl {{ $n->read_at ? 'bg-uni-ink/5 text-uni-ink/40' : 'bg-uni-gold/20 text-uni-golddark' }} flex items-center justify-center shrink-0 text-base">{{ $icon }}</span>
                            <div class="flex-1 min-w-0">
                                <div class="font-bold text-sm">{{ $n->data['title'] ?? 'Notification' }}</div>
                                <div class="text-sm text-uni-ink/70">{{ $n->data['body'] ?? '' }}</div>
                                <div class="text-[11px] text-uni-ink/50 mt-0.5">{{ $n->created_at->diffForHumans() }}</div>
                            </div>
                            @unless($n->read_at)<span class="w-2.5 h-2.5 rounded-full bg-uni-gold mt-2 shrink-0 shadow-[0_0_8px_rgba(245,184,0,0.6)]"></span>@endunless
                        </a>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="bg-uni-cream text-uni-ink rounded-[20px] p-12 text-center ring-1 ring-black/5">
                <svg class="uni-bob w-16 h-16 mx-auto mb-3 text-uni-teal/40" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                <p class="text-uni-ink/50">No notifications yet.</p>
            </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
</x-app-layout>
