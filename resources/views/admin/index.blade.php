<x-app-layout>
    <x-slot:title>Admin</x-slot:title>
    <h1 class="text-2xl font-extrabold mb-5">Admin Dashboard <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
        @foreach($stats as $k => $v)<div class="bg-uni-cream text-uni-ink rounded-2xl p-4 text-center"><div class="text-2xl font-extrabold">{{ $v }}</div><div class="text-xs text-uni-ink/60 capitalize">{{ str_replace('_',' ',$k) }}</div></div>@endforeach
    </div>
    <div class="grid md:grid-cols-2 gap-4">
        <div class="bg-uni-cream text-uni-ink rounded-2xl p-5">
            <h2 class="font-extrabold mb-3">Open reports</h2>
            @forelse($reports as $r)
                <div class="py-2.5 border-b border-uni-ink/10 last:border-0 flex items-start gap-3">
                    <div class="flex-1"><div class="text-sm font-bold">{{ $r->reason }}</div><div class="text-xs text-uni-ink/60">by {{ $r->reporter->name }} · {{ $r->reportable_type }} #{{ $r->reportable_id }} · {{ $r->created_at->diffForHumans() }}</div>@if($r->details)<div class="text-xs text-uni-ink/70 mt-1">{{ $r->details }}</div>@endif</div>
                    <form method="POST" action="{{ route('admin.reports.resolve', $r) }}">@csrf<button class="text-xs font-bold text-green-700 border border-green-300 rounded-full px-3 py-1">Resolve</button></form>
                </div>
            @empty<p class="text-sm text-uni-ink/50">No open reports 🎉</p>@endforelse
        </div>
        <div class="bg-uni-cream text-uni-ink rounded-2xl p-5">
            <h2 class="font-extrabold mb-3">Latest users</h2>
            @foreach($users as $u)
                <div class="py-2 border-b border-uni-ink/10 last:border-0 flex items-center gap-3">
                    <div class="flex-1"><div class="text-sm font-bold">{{ $u->name }}</div><div class="text-xs text-uni-ink/60">{{ $u->university?->displayName() }} · {{ $u->email }}</div></div>
                    @if($u->role !== 'admin')<form method="POST" action="{{ route('admin.users.suspend', $u) }}">@csrf<button class="text-xs font-bold text-red-600 border border-red-200 rounded-full px-3 py-1">Suspend</button></form>@endif
                </div>
            @endforeach
        </div>
        <div class="bg-uni-cream text-uni-ink rounded-2xl p-5">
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
    <div class="bg-uni-cream text-uni-ink rounded-2xl p-5 mt-4">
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
</x-app-layout>
