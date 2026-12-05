<x-app-layout>
    <x-slot:title>Admin</x-slot:title>
    <h1 class="text-2xl font-extrabold mb-5">Admin Dashboard <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>
    @php
        $statLinks = [
            'users' => ['#latest-users', 'Latest users'],
            'events' => ['#events', 'Events'],
            'listings' => [route('listings.index'), 'Listings'],
            'universities' => ['#universities', 'Students per university'],
            'reports_open' => ['#open-reports', 'Open reports'],
        ];
    @endphp
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
        @foreach($stats as $k => $v)
            <a href="{{ $statLinks[$k][0] }}" title="View {{ $statLinks[$k][1] }}" class="bg-uni-cream text-uni-ink rounded-2xl p-4 text-center transition hover:bg-uni-gold/20 hover:shadow-md">
                <div class="text-2xl font-extrabold">{{ $v }}</div>
                <div class="text-xs text-uni-ink/60 capitalize">{{ str_replace('_',' ',$k) }}</div>
            </a>
        @endforeach
    </div>
    <div class="grid md:grid-cols-2 gap-4">
        <div id="open-reports" class="bg-uni-cream text-uni-ink rounded-2xl p-5 scroll-mt-6">
            <h2 class="font-extrabold mb-3">Open reports</h2>
            @forelse($reports as $r)
                <div class="py-2.5 border-b border-uni-ink/10 last:border-0 flex items-start gap-3">
                    <div class="flex-1"><div class="text-sm font-bold">{{ $r->reason }}</div><div class="text-xs text-uni-ink/60">by {{ $r->reporter->name }} · {{ $r->reportable_type }} #{{ $r->reportable_id }} · {{ $r->created_at->diffForHumans() }}</div>@if($r->details)<div class="text-xs text-uni-ink/70 mt-1">{{ $r->details }}</div>@endif</div>
                    <form method="POST" action="{{ route('admin.reports.resolve', $r) }}">@csrf<button class="text-xs font-bold text-green-700 border border-green-300 rounded-full px-3 py-1">Resolve</button></form>
                </div>
            @empty<p class="text-sm text-uni-ink/50">No open reports 🎉</p>@endforelse
        </div>
        <div id="latest-users" class="bg-uni-cream text-uni-ink rounded-2xl p-5 scroll-mt-6">
            <h2 class="font-extrabold mb-3">Latest users</h2>
            @foreach($users as $u)
                <div class="py-2 border-b border-uni-ink/10 last:border-0 flex items-center gap-3">
                    <div class="flex-1"><div class="text-sm font-bold">{{ $u->name }}</div><div class="text-xs text-uni-ink/60">{{ $u->university?->displayName() }} · {{ $u->email }}</div></div>
                    @if($u->role !== 'admin')<form method="POST" action="{{ route('admin.users.suspend', $u) }}">@csrf<button class="text-xs font-bold text-red-600 border border-red-200 rounded-full px-3 py-1">Suspend</button></form>@endif
                </div>
            @endforeach
        </div>
        <div id="universities" class="bg-uni-cream text-uni-ink rounded-2xl p-5 scroll-mt-6">
            <h2 class="font-extrabold mb-3">Students per university</h2>
            @foreach($perUniversity as $u)
                <div class="flex justify-between py-1.5 text-sm border-b border-uni-ink/10 last:border-0"><span>{{ $u->short_name ?: $u->name }}</span><span class="font-bold">{{ $u->students_count }}</span></div>
            @endforeach
            <form method="POST" action="{{ route('admin.universities.store') }}" class="mt-4 flex gap-2">
                @csrf
                <input name="name" required placeholder="New university" class="flex-1 rounded-xl border-uni-ink/15 text-sm">
                <input name="short_name" placeholder="Short" class="w-20 rounded-xl border-uni-ink/15 text-sm">
                <select name="county_id" required class="rounded-xl border-uni-ink/15 text-sm"><option value="">County</option>@foreach(\App\Models\County::orderBy('name')->get() as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                <button class="bg-uni-gold text-uni-tealdeep font-bold px-4 rounded-full text-sm">Add</button>
            </form>
        </div>
        <div class="bg-uni-cream text-uni-ink rounded-2xl p-5">
            <h2 class="font-extrabold mb-3">Send announcement</h2>
            <form method="POST" action="{{ route('admin.announce') }}">
                @csrf
                <textarea name="message" rows="3" required placeholder="Message to all students…" class="w-full rounded-xl border-uni-ink/15 text-sm"></textarea>
                <button class="mt-2 bg-uni-gold text-uni-tealdeep font-bold px-5 py-2 rounded-full text-sm">Broadcast 📣</button>
            </form>
        </div>
    </div>
    <div id="events" class="bg-uni-cream text-uni-ink rounded-2xl p-5 mt-4 scroll-mt-6">
        <h2 class="font-extrabold mb-3">Events <span class="text-xs font-normal text-uni-ink/50">({{ $events->count() }})</span></h2>
        @forelse($events as $e)
            <details class="py-2.5 border-b border-uni-ink/10 last:border-0">
                <summary class="flex items-center gap-3 cursor-pointer list-none">
                    @if($e->coverUrl())<img src="{{ $e->coverUrl() }}" class="w-14 h-10 rounded-lg object-cover bg-uni-ink/10" alt="">@else<div class="w-14 h-10 rounded-lg bg-uni-ink/10"></div>@endif
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-bold truncate">{{ $e->title }}</div>
                        <div class="text-xs text-uni-ink/60">{{ $e->starts_at?->format('j M Y, g:ia') }} · {{ $e->venue ?: 'no venue' }} · by {{ $e->organizer?->name }} · {{ $e->status }}</div>
                    </div>
                    <span class="text-xs font-bold text-uni-ink/40">manage ▾</span>
                </summary>
                <div class="mt-3 pl-17 space-y-3">
                    <form method="POST" action="{{ route('admin.events.update', $e) }}" class="grid sm:grid-cols-2 gap-2">
                        @csrf @method('PATCH')
                        <input name="title" value="{{ $e->title }}" required class="rounded-xl border-uni-ink/15 text-sm">
                        <input name="venue" value="{{ $e->venue }}" placeholder="Venue" class="rounded-xl border-uni-ink/15 text-sm">
                        <select name="venue_id" class="rounded-xl border-uni-ink/15 text-sm">
                            <option value="">— no listed venue —</option>
                            @foreach($venues as $v)<option value="{{ $v->id }}" @selected($e->venue_id === $v->id)>{{ $v->name }}</option>@endforeach
                        </select>
                        <label class="flex items-center gap-2 text-xs font-bold text-uni-ink/70"><input type="checkbox" name="is_editors_pick" value="1" @checked($e->is_editors_pick) class="rounded text-uni-teal"> ★ Editor's pick</label>
                        <input name="starts_at" type="datetime-local" value="{{ $e->starts_at?->format('Y-m-d\TH:i') }}" class="rounded-xl border-uni-ink/15 text-sm">
                        <input name="ends_at" type="datetime-local" value="{{ $e->ends_at?->format('Y-m-d\TH:i') }}" class="rounded-xl border-uni-ink/15 text-sm">
                        <textarea name="description" rows="2" placeholder="Description" class="sm:col-span-2 rounded-xl border-uni-ink/15 text-sm">{{ $e->description }}</textarea>
                        <button class="sm:col-span-2 bg-uni-gold text-uni-tealdeep font-bold px-4 py-2 rounded-full text-sm w-fit">Save details</button>
                    </form>
                    <form method="POST" action="{{ route('admin.events.cover', $e) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="file" name="cover_image" accept="image/*" class="text-xs">
                        <span class="text-xs text-uni-ink/50">or pick a bundled image:</span>
                        <select name="seed_cover" class="rounded-xl border-uni-ink/15 text-xs">
                            <option value="">—</option>
                            @foreach($seedCovers as $sc)<option value="{{ $sc }}">{{ basename($sc, '.jpg') }}</option>@endforeach
                        </select>
                        <button class="bg-uni-teal text-white font-bold px-4 py-1.5 rounded-full text-xs">Set cover</button>
                    </form>
                    <div class="flex gap-2">
                        @if($e->cover_image)
                            <form method="POST" action="{{ route('admin.events.cover.remove', $e) }}">@csrf @method('DELETE')<button class="text-xs font-bold text-red-600 border border-red-200 rounded-full px-3 py-1">Remove cover</button></form>
                        @endif
                        <form method="POST" action="{{ route('admin.events.destroy', $e) }}" onsubmit="return confirm('Delete this event permanently?')">@csrf @method('DELETE')<button class="text-xs font-bold text-red-600 border border-red-200 rounded-full px-3 py-1">Delete event</button></form>
                    </div>
                </div>
            </details>
        @empty<p class="text-sm text-uni-ink/50">No events yet.</p>@endforelse
    </div>
    <div id="venues" class="bg-uni-cream text-uni-ink rounded-2xl p-5 mt-4 scroll-mt-6">
        <h2 class="font-extrabold mb-3">Venues <span class="text-xs font-normal text-uni-ink/50">({{ $venues->count() }}) — "Where should I go?"</span></h2>
        <form method="POST" action="{{ route('admin.venues.store') }}" class="grid sm:grid-cols-2 gap-2 mb-4">
            @csrf
            <input name="name" required placeholder="Venue name" class="rounded-xl border-uni-ink/15 text-sm">
            <input name="location" placeholder="Location" class="rounded-xl border-uni-ink/15 text-sm">
            <input name="description" placeholder="Short description" class="sm:col-span-2 rounded-xl border-uni-ink/15 text-sm">
            <select name="university_id" class="rounded-xl border-uni-ink/15 text-sm"><option value="">All universities</option>@foreach($adminUniversities as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
            <label class="flex items-center gap-2 text-xs font-bold text-uni-ink/70"><input type="checkbox" name="is_featured" value="1" class="rounded text-uni-teal"> ★ Featured</label>
            <button class="bg-uni-gold text-uni-tealdeep font-bold px-4 py-2 rounded-full text-sm w-fit">Add venue</button>
        </form>
        @foreach($venues as $v)
            <details class="py-2.5 border-b border-uni-ink/10 last:border-0">
                <summary class="flex items-center gap-3 cursor-pointer list-none">
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-bold truncate">{{ $v->name }} @if($v->is_featured)<span class="text-uni-golddark">★</span>@endif @unless($v->is_active)<span class="text-xs text-red-600">(hidden)</span>@endunless</div>
                        <div class="text-xs text-uni-ink/60">{{ $v->location ?: '—' }} · {{ $v->upcoming_events_count }} upcoming · {{ $v->university?->displayName() ?? 'All universities' }}</div>
                    </div>
                    <span class="text-xs font-bold text-uni-ink/40">manage ▾</span>
                </summary>
                <form method="POST" action="{{ route('admin.venues.update', $v) }}" class="mt-3 pl-4 space-y-2">
                    @csrf @method('PATCH')
                    <div class="grid sm:grid-cols-2 gap-2">
                        <input name="name" value="{{ $v->name }}" required class="rounded-xl border-uni-ink/15 text-sm">
                        <input name="location" value="{{ $v->location }}" placeholder="Location" class="rounded-xl border-uni-ink/15 text-sm">
                    </div>
                    <textarea name="description" rows="2" placeholder="Description" class="w-full rounded-xl border-uni-ink/15 text-sm">{{ $v->description }}</textarea>
                    <div class="flex flex-wrap items-center gap-4">
                        <select name="university_id" class="rounded-xl border-uni-ink/15 text-sm"><option value="">All universities</option>@foreach($adminUniversities as $u)<option value="{{ $u->id }}" @selected($v->university_id === $u->id)>{{ $u->name }}</option>@endforeach</select>
                        <label class="flex items-center gap-2 text-xs font-bold"><input type="checkbox" name="is_featured" value="1" @checked($v->is_featured) class="rounded text-uni-teal"> Featured</label>
                        <label class="flex items-center gap-2 text-xs font-bold"><input type="checkbox" name="is_active" value="1" @checked($v->is_active) class="rounded text-uni-teal"> Visible</label>
                        <button class="bg-uni-gold text-uni-tealdeep font-bold px-4 py-1.5 rounded-full text-xs">Save</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('admin.venues.destroy', $v) }}" class="mt-2 pl-4" onsubmit="return confirm('Delete this venue? Events keep their venue name.')">@csrf @method('DELETE')<button class="text-xs font-bold text-red-600 border border-red-200 rounded-full px-3 py-1">Delete venue</button></form>
            </details>
        @endforeach
    </div>
</x-app-layout>
