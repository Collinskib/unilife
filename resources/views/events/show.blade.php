<x-app-layout>
    <x-slot:title>{{ $event->title }}</x-slot:title>
    <div class="{{ $canChat ? 'max-w-7xl' : 'max-w-3xl' }}">
    <div class="{{ $canChat ? 'grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] gap-6 items-start' : '' }}">
        <div class="min-w-0">
        <div class="uni-card overflow-hidden">
            <div class="p-3 md:p-4 pb-0">
                @include('partials.image-carousel', [
                    'video' => $event->coverVideoUrl(),
                    'poster' => $event->coverUrl(),
                    'images' => $event->galleryImageUrls(),
                    'title' => $event->title,
                    'statusLabel' => $event->status === 'cancelled' ? 'Cancelled' : null,
                ])
            </div>
            <div class="p-5 md:p-7">
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="bg-uni-teal text-uni-gold text-xs font-bold px-3 py-1 rounded-full">{{ $event->category }}</span>
                    @if($event->is_paid)<span class="bg-uni-gold text-uni-tealdeep text-xs font-bold px-3 py-1 rounded-full">KSh {{ number_format($event->price) }}</span>@else<span class="bg-green-600/15 text-green-800 text-xs font-bold px-3 py-1 rounded-full">Free</span>@endif
                    <span class="text-xs text-uni-ink/50">{{ $event->eligibility === 'all' ? 'Open to all universities' : ($event->university?->name.' only') }}</span>
                    @if($event->is_editors_pick)<span class="bg-uni-gold text-uni-tealdeep text-xs font-bold px-3 py-1 rounded-full">★ Editor's pick</span>@endif
                    @if(($event->visibility ?? 'public') === 'invite')<span class="bg-uni-teal text-uni-gold text-xs font-bold px-3 py-1 rounded-full">🔒 Invite only — share the link to invite</span>@endif
                </div>
                @if($event->starts_at->isFuture())
                    @php $hoursLeft = now()->diffInHours($event->starts_at, false); @endphp
                    <div class="mb-3"><span class="uni-count inline-block bg-uni-gold/15 border border-uni-gold/50 text-uni-gold px-3 py-1 rounded-full text-xs font-bold {{ $hoursLeft < 24 ? 'animate-pulse' : '' }}">⏱ {{ $event->starts_at->isToday() ? 'Today' : ($event->starts_at->isTomorrow() ? 'Tomorrow' : $event->starts_at->format('D j M')) }} · {{ $event->starts_at->format('g:i A') }}@if($hoursLeft < 24 && $hoursLeft > 0) · in {{ $hoursLeft }}h @endif</span></div>
                @endif
                <h1 class="text-2xl md:text-3xl font-extrabold">{{ $event->title }}</h1>
                <div class="mt-3 grid sm:grid-cols-2 gap-2 text-sm text-uni-ink/75">
                    <div>📅 {{ $event->starts_at->format('l, j F Y · g:i A') }}</div>
                    <div>📍 @if($event->venuePlace)<a href="{{ route('venues.show', $event->venuePlace) }}" class="font-semibold text-uni-teal hover:underline">{{ $event->venue }}</a>@else{{ $event->venue }}@endif{{ $event->location ? ' · '.$event->location : '' }}</div>
                    <div>🏛️ {{ $event->university?->name }}</div>
                    <div>👥 {{ $event->attendees_count }} going{{ $event->max_participants ? ' / '.$event->max_participants.' max' : '' }}</div>
                    <div class="sm:col-span-2">Organized by <a class="font-semibold text-uni-teal hover:underline" href="{{ route('people.show', $event->organizer->username ?: $event->organizer->id) }}">{{ $event->organizer->name }}</a></div>
                </div>
                @if($event->description)
                    <p class="mt-4 text-uni-ink/80 whitespace-pre-line leading-relaxed">{{ $event->description }}</p>
                @endif

                @if($event->status === 'active')
                    <div class="mt-6 flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('events.rsvp', $event) }}">@csrf<input type="hidden" name="type" value="going">
                            <button class="hover:-translate-y-0.5 hover:shadow-lg active:scale-95 transition-all px-6 py-2 rounded-full font-bold text-sm {{ $status==='going' ? 'bg-uni-teal text-uni-gold border border-uni-gold/40' : 'bg-uni-gold text-uni-tealdeep hover:bg-uni-golddark' }}" {{ $event->isFull() && $status!=='going' ? 'disabled title=Event is full' : '' }}>
                                {{ $status==='going' ? '✓ Going' : ($event->isFull() ? 'Event full' : 'I\'m going') }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('events.rsvp', $event) }}">@csrf<input type="hidden" name="type" value="interested">
                            <button class="hover:-translate-y-0.5 hover:shadow-lg active:scale-95 transition-all px-5 py-2 rounded-full font-semibold text-sm border {{ $status==='interested' ? 'bg-uni-teal text-uni-gold border-uni-gold/40' : 'border-uni-ink/20 text-uni-ink/70 hover:border-uni-gold' }}">{{ $status==='interested' ? '✓ Interested' : 'Interested' }}</button>
                        </form>
                        <form method="POST" action="{{ route('events.save', $event) }}">@csrf
                            <button class="hover:-translate-y-0.5 hover:shadow-lg active:scale-95 transition-all px-5 py-2 rounded-full font-semibold text-sm border border-uni-ink/20 text-uni-ink/70 hover:border-uni-gold">{{ $saved ? '★ Saved' : '☆ Save for later' }}</button>
                        </form>
                        <form method="POST" action="{{ route('events.play', $event) }}">@csrf
                            <button class="hover:-translate-y-0.5 hover:shadow-lg active:scale-95 transition-all px-5 py-2 rounded-full font-semibold text-sm border {{ $inPlay ? 'bg-uni-teal text-uni-gold border-uni-gold/40' : 'border-uni-ink/20 text-uni-ink/70 hover:border-uni-gold' }}">{{ $inPlay ? 'In my weekend' : 'Add to weekend' }}</button>
                        </form>
                        <a href="{{ route('messages.to', $event->organizer->username ?: $event->organizer->id) }}" class="hover:-translate-y-0.5 hover:shadow-lg active:scale-95 transition-all px-5 py-2 rounded-full font-semibold text-sm border border-uni-ink/20 text-uni-ink/70 hover:border-uni-gold">Message organizer</a>
                        <a href="{{ $event->calendarUrl() }}" target="_blank" rel="noopener" class="hover:-translate-y-0.5 hover:shadow-lg active:scale-95 transition-all px-5 py-2 rounded-full font-semibold text-sm border border-uni-ink/20 text-uni-ink/70 hover:border-uni-gold">📅 Add to Google Calendar</a>
                        <button type="button" id="shareevent" data-url="{{ route('events.show', $event) }}" data-title="{{ $event->title }}" class="hover:-translate-y-0.5 hover:shadow-lg active:scale-95 transition-all px-5 py-2 rounded-full font-semibold text-sm border border-uni-ink/20 text-uni-ink/70 hover:border-uni-gold">🔗 Share</button>
                    </div>
                @endif

                @if($isOrganizer)
                    <div class="mt-6 pt-5 border-t border-uni-ink/10 flex flex-wrap gap-2">
                        <a href="{{ route('events.attendees', $event) }}" class="hover:-translate-y-0.5 hover:shadow-lg active:scale-95 transition-all px-4 py-2 rounded-full text-sm font-semibold bg-uni-teal text-white">Manage attendees ({{ $event->attendees_count }})</a>
                        <a href="{{ route('events.edit', $event) }}" class="hover:-translate-y-0.5 hover:shadow-lg active:scale-95 transition-all px-4 py-2 rounded-full text-sm font-semibold border border-uni-ink/20">Edit event</a>
                        <form method="POST" action="{{ route('events.cancel', $event) }}" onsubmit="return confirm('Cancel this event? Attendees will be notified.')">@csrf
                            <button class="hover:-translate-y-0.5 hover:shadow-lg active:scale-95 transition-all px-4 py-2 rounded-full text-sm font-semibold text-red-600 border border-red-200 hover:bg-red-50">Cancel event</button>
                        </form>
                        <form method="POST" action="{{ route('events.destroy', $event) }}" onsubmit="return confirm('Delete this event permanently? Attendees will be notified.')">@csrf @method('DELETE')
                            <button class="hover:-translate-y-0.5 hover:shadow-lg active:scale-95 transition-all px-4 py-2 rounded-full text-sm font-semibold text-white bg-red-600 hover:bg-red-700">Delete</button>
                        </form>
                    </div>
                @endif

                <form method="POST" action="{{ route('reports.store') }}" class="mt-4">
                    @csrf
                    <input type="hidden" name="reportable_type" value="event">
                    <input type="hidden" name="reportable_id" value="{{ $event->id }}">
                    <input type="hidden" name="reason" value="Inappropriate content">
                    <button class="text-xs text-uni-ink/40 hover:text-red-500 underline">Report this event</button>
                </form>
            </div>
        </div>


        @if($going->count())
            <div class="mt-6 uni-card p-5">
                <h2 class="font-extrabold mb-3">Who's going</h2>
                <div class="flex flex-wrap items-center">
                    <div class="flex -space-x-3 group/stack">
                        @foreach($going->take(10) as $g)
                            <a href="{{ route('people.show', $g->username ?: $g->id) }}" title="{{ $g->name }}" class="flex items-center bg-uni-cream rounded-full pr-3 pl-1 py-1 text-sm ring-2 ring-uni-cream transition-all duration-300 group-hover/stack:translate-x-0 hover:z-10 hover:scale-110">
                                <span class="w-8 h-8 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center text-[10px] font-bold overflow-hidden">@if($g->avatar)<img src="{{ Storage::url($g->avatar) }}" class="w-full h-full object-cover">@else{{ $g->initials() }}@endif</span>
                                <span class="max-w-0 overflow-hidden group-hover/stack:max-w-[140px] transition-all duration-300">{{ $g->name }}</span>
                            </a>
                        @endforeach
                    </div>
                    @if($going->count() > 10)<span class="ml-3 text-sm font-bold text-uni-ink/50">+{{ $going->count() - 10 }} more</span>@endif
                </div>
            </div>
        @endif
        </div>{{-- left column: event details --}}

        @if($canChat)
        <div class="lg:sticky lg:top-4 mt-6 lg:mt-0 min-w-0">
            <div class="rounded-[20px] bg-gradient-to-br from-uni-gold/15 via-transparent to-uni-teal/20 p-[1.5px]"><div class="rounded-[19px] overflow-hidden">@include('events.chat')</div></div>
        </div>
        @endif
    </div>{{-- grid --}}
    </div>
    <script>
    (function(){
        var b=document.getElementById('shareevent');if(!b)return;
        b.addEventListener('click',function(){
            var url=b.dataset.url,title=b.dataset.title;
            if(navigator.share){navigator.share({title:title,url:url}).catch(function(){});return;}
            var done=function(){b.textContent='✓ Link copied';setTimeout(function(){b.textContent='🔗 Share';},1600);};
            if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(url).then(done,done);}
            else{var t=document.createElement('textarea');t.value=url;document.body.appendChild(t);t.select();document.execCommand('copy');t.remove();done();}
        });
    })();
    </script>
</x-app-layout>
