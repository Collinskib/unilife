<x-app-layout>
    <x-slot:title>Make your play</x-slot:title>

    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight">Make your play <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>
            <p class="text-sm text-white/60 mt-2">Your weekend itinerary — drag to reorder, then map your route.</p>
        </div>
        @if($days->isNotEmpty())
            <button type="button" onclick="document.getElementById('route-modal').classList.remove('hidden')"
                class="bg-uni-teal text-uni-gold font-bold text-sm px-5 py-2.5 rounded-full hover:bg-uni-tealdeep transition-all active:scale-95 shadow-md">
                🗺️ View route
            </button>
        @endif
    </div>

    @if($days->isEmpty())
        <div class="bg-uni-cream text-uni-ink rounded-[20px] p-10 text-center ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
            <svg class="uni-bob w-16 h-16 mx-auto mb-3 text-uni-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg>
            <p class="font-extrabold text-lg">No plays planned yet</p>
            <p class="text-sm text-uni-ink/70 mt-1">Browse events and tap “Add to weekend” to build your itinerary.</p>
            <a href="{{ route('events.index') }}" class="inline-block mt-4 bg-uni-gold text-uni-tealdeep font-bold px-6 py-2 rounded-full text-sm hover:bg-uni-golddark transition-colors">Browse events</a>
        </div>
    @else
        <div class="space-y-6">
            @foreach($days as $day => $dayEvents)
                <div>
                    <div class="flex items-center gap-3 mb-3">
                        <h2 class="font-extrabold text-uni-gold">{{ $day }}</h2>
                        <span class="text-[11px] font-bold text-white/40 bg-white/5 border border-white/10 rounded-full px-2.5 py-0.5">{{ $dayEvents->count() }} stop{{ $dayEvents->count() === 1 ? '' : 's' }}</span>
                    </div>
                    <div class="uni-tl space-y-0" data-day="{{ $day }}">
                        @foreach($dayEvents as $i => $e)
                            <div class="uni-tl-item uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-4 flex items-center gap-3 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] transition-all duration-300 hover:-translate-y-0.5 hover:shadow-[0_14px_30px_rgba(0,43,37,0.45)]"
                                 style="--i:{{ $i }}" draggable="true" data-id="{{ $e->id }}">
                                <div class="uni-tl-dot w-8 h-8 rounded-full bg-uni-gold text-uni-tealdeep font-extrabold text-sm flex items-center justify-center shrink-0 shadow-md">{{ $i + 1 }}</div>
                                <div class="cursor-grab active:cursor-grabbing text-uni-ink/25 hover:text-uni-ink/50 transition-colors shrink-0 select-none" data-tooltip="Drag to reorder">⠿</div>
                                <div class="flex-1 min-w-0">
                                    <a href="{{ route('events.show', $e) }}" class="font-bold text-sm hover:text-uni-teal transition-colors">{{ $e->title }}</a>
                                    <div class="text-xs text-uni-ink/70 mt-0.5">
                                        {{ $e->starts_at->format('g:i A') }} · {{ $e->venue }}@if($e->venuePlace) · <a href="{{ route('venues.show', $e->venuePlace) }}" class="text-uni-teal hover:underline">{{ $e->venuePlace->name }}</a>@endif
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('events.play', $e) }}">@csrf
                                    <button class="text-xs font-bold text-red-600 border border-red-200 rounded-full px-3 py-1 hover:bg-red-50 transition-colors" title="Remove from play">Remove</button>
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

    {{-- Route modal — venue pins as map links --}}
    @if($days->isNotEmpty())
        <div id="route-modal" class="hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4 bg-black/60 backdrop-blur-sm" onclick="if(event.target===this)this.classList.add('hidden')">
            <div class="bg-uni-cream text-uni-ink rounded-[24px] w-full max-w-md max-h-[80vh] overflow-y-auto p-6 shadow-2xl uni-pop">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h3 class="text-lg font-extrabold">Your route</h3>
                        <p class="text-xs text-uni-ink/50 mt-0.5">Tap a stop to open it in Google Maps.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('route-modal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-black/5 hover:bg-black/10 flex items-center justify-center font-bold text-uni-ink/70 transition-colors" aria-label="Close">✕</button>
                </div>
                <div class="space-y-4">
                    @foreach($days as $day => $dayEvents)
                        <div>
                            <p class="text-[11px] font-extrabold uppercase tracking-widest text-uni-teal mb-2">{{ $day }}</p>
                            <div class="space-y-1.5">
                                @foreach($dayEvents as $i => $e)
                                    @php $query = trim(($e->venuePlace?->name ?? $e->venue).' '.$e->location.' '.$e->university?->name); @endphp
                                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($query) }}" target="_blank" rel="noopener"
                                       class="flex items-center gap-3 bg-white/60 border border-black/5 rounded-xl px-3 py-2.5 hover:border-uni-gold/60 hover:-translate-y-0.5 transition-all group">
                                        <span class="w-6 h-6 rounded-full bg-uni-teal text-uni-gold text-[11px] font-extrabold flex items-center justify-center shrink-0">{{ $i + 1 }}</span>
                                        <span class="flex-1 min-w-0">
                                            <span class="block text-sm font-bold truncate group-hover:text-uni-teal transition-colors">{{ $e->title }}</span>
                                            <span class="block text-[11px] text-uni-ink/50 truncate">{{ $e->starts_at->format('g:i A') }} · {{ $e->venuePlace?->name ?? $e->venue }}</span>
                                        </span>
                                        <span class="text-uni-teal/40 group-hover:text-uni-teal transition-colors">↗</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <script>
        (function () {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
            document.querySelectorAll('.uni-tl').forEach(list => {
                let dragged = null;
                list.addEventListener('dragstart', e => {
                    dragged = e.target.closest('.uni-tl-item');
                    if (dragged) { dragged.classList.add('opacity-40'); e.dataTransfer.effectAllowed = 'move'; }
                });
                list.addEventListener('dragover', e => {
                    e.preventDefault();
                    const over = e.target.closest('.uni-tl-item');
                    if (!over || over === dragged) return;
                    const rect = over.getBoundingClientRect();
                    const after = (e.clientY - rect.top) > rect.height / 2;
                    list.insertBefore(dragged, after ? over.nextSibling : over);
                });
                list.addEventListener('dragend', () => {
                    if (!dragged) return;
                    dragged.classList.remove('opacity-40');
                    const ids = [...list.querySelectorAll('.uni-tl-item')].map(el => el.dataset.id);
                    fetch('{{ route('play.reorder') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({ day: list.dataset.day, ids }),
                    }).then(r => { if (!r.ok) uniToast('Could not save order'); })
                      .catch(() => uniToast('Could not save order'));
                    dragged = null;
                    renumber(list);
                });
                function renumber(el) {
                    el.querySelectorAll('.uni-tl-dot').forEach((d, i) => d.textContent = i + 1);
                }
            });
        })();
        </script>
    @endif
</x-app-layout>
