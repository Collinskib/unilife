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
</x-app-layout>
