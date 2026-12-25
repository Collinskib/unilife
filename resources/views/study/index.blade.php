<x-app-layout>
    <x-slot:title>Study</x-slot:title>
    <h1 class="text-2xl font-extrabold text-white tracking-tight mb-4">Study <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>

    <div class="flex overflow-x-auto max-w-full bg-white/5 border border-white/10 rounded-full p-1 mb-5 gap-1">
        @foreach(['groups' => 'Study Groups', 'questions' => 'Q&A', 'partners' => 'Study Partners'] as $k => $label)
            <a href="{{ route('study.index', ['tab' => $k]) }}" class="shrink-0 px-4 py-1.5 rounded-full text-sm font-bold whitespace-nowrap transition {{ $tab === $k ? 'bg-uni-gold text-uni-tealdeep shadow-sm' : 'text-white/60 hover:text-white' }}">{{ $label }}</a>
        @endforeach
    </div>

    @if($tab === 'groups')
        <div class="grid md:grid-cols-3 gap-4">
            <div class="md:col-span-2 space-y-3">
                <div class="flex flex-wrap gap-2">
                    <form method="GET" class="flex flex-wrap gap-2 flex-1 min-w-0"><input type="hidden" name="tab" value="groups"><input name="q" value="{{ $filters['search'] }}" placeholder="Search groups…" class="flex-1 min-w-0 bg-uni-cream text-uni-ink rounded-full px-4 py-2 text-sm border-0"><input name="course" value="{{ $filters['course'] }}" placeholder="Course" class="w-24 sm:w-36 shrink-0 bg-uni-cream text-uni-ink rounded-full px-4 py-2 text-sm border-0"><button class="shrink-0 bg-uni-gold text-uni-tealdeep font-bold px-4 rounded-full text-sm">Go</button></form>
                    <button type="button" onclick="var c=document.getElementById('newgroupcard');c.classList.toggle('hidden');if(!c.classList.contains('hidden'))c.scrollIntoView({behavior:'smooth',block:'center'});this.textContent=c.classList.contains('hidden')?'＋ New group':'× Close'" class="shrink-0 bg-uni-teal text-uni-gold font-bold px-4 rounded-full text-sm">＋ New group</button>
                </div>
                @forelse($groups as $g)
                    @php($myMembership = $g->members->first())
                    @php($isGroupAdmin = $g->created_by === auth()->id() || $myMembership?->pivot?->role === 'admin')
                    <div class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-4 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:shadow-[0_14px_30px_rgba(0,43,37,0.45)] transition-shadow" style="--i:{{ $loop->index % 8 }}">
                        <div class="flex flex-wrap items-start gap-3">
                            @if($g->cover_image)
                                <img src="{{ $g->coverUrl() }}" alt="" class="w-16 h-16 rounded-2xl object-cover shrink-0 ring-1 ring-black/10">
                            @else
                                <div class="w-16 h-16 rounded-2xl bg-uni-teal text-uni-gold flex items-center justify-center font-bold shrink-0 text-xl">{{ mb_substr($g->name, 0, 1) }}</div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <div class="font-extrabold">{{ $g->name }}</div>
                                <div class="text-xs text-uni-ink/70">{{ $g->course }} · {{ $g->university?->displayName() }} · {{ $g->members_count }} members</div>
                                @if($g->description)<p class="text-sm text-uni-ink/75 mt-1">{{ Str::limit($g->description, 120) }}</p>@endif
                            </div>
                            <div class="shrink-0">
                                @if($myGroupIds->has($g->id))
                                    <form method="POST" action="{{ route('study.groups.leave', $g) }}">@csrf<button class="px-4 py-1.5 rounded-full text-sm font-semibold border border-uni-ink/20 text-uni-ink/70">Leave</button></form>
                                @else
                                    <form method="POST" action="{{ route('study.groups.join', $g) }}">@csrf<button class="px-4 py-1.5 rounded-full text-sm font-bold bg-uni-gold text-uni-tealdeep">Join</button></form>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3 pt-3 border-t border-uni-ink/10 flex flex-wrap items-center gap-2 text-xs">
                            @if($g->next_meeting_at)
                                <span class="bg-uni-gold/20 text-uni-golddark border border-uni-gold/40 rounded-full px-3 py-1 font-bold">📅 {{ $g->next_meeting_at->format('D, j M · g:i A') }}</span>
                                <a href="{{ $g->calendarUrl() }}" target="_blank" rel="noopener" class="px-3 py-1 rounded-full font-semibold bg-uni-teal text-uni-gold hover:bg-uni-tealdeep transition-colors">Add to Calendar</a>
                            @else
                                <span class="text-uni-ink/40">No meeting scheduled yet</span>
                            @endif

                            @if($isGroupAdmin)
                                <form method="POST" action="{{ route('study.groups.meeting-time', $g) }}" class="flex items-center gap-1.5 ml-auto">
                                    @csrf
                                    <input type="datetime-local" name="next_meeting_at" value="{{ $g->next_meeting_at?->format('Y-m-d\TH:i') }}" class="rounded-lg border-uni-ink/15 text-[11px] px-2 py-1">
                                    <button class="px-2.5 py-1 rounded-full font-semibold bg-uni-ink/5 text-uni-ink/70 hover:bg-uni-ink/10">Set</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="bg-uni-cream text-uni-ink rounded-[20px] p-8 text-center text-uni-ink/50 ring-1 ring-black/5">No public study groups yet — create one!</div>
                @endforelse
                {{ $groups->links() }}
            </div>
            <div class="space-y-3">
                <div id="newgroupcard" class="hidden uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-4 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
                    <h2 class="font-extrabold mb-3">Create a group</h2>
                    <form method="POST" action="{{ route('study.groups.store') }}" enctype="multipart/form-data" class="space-y-2">
                        @csrf
                        <input type="file" name="cover_image" accept="image/*" class="w-full text-xs text-uni-ink/70 file:mr-2 file:rounded-full file:border-0 file:bg-uni-teal file:text-uni-gold file:px-3 file:py-1.5 file:text-xs file:font-bold">
                        <input name="name" required placeholder="Group name" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm">
                        <input name="course" placeholder="Course (e.g. BSc CS)" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm">
                        <input name="subject" placeholder="Subject" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm">
                        <textarea name="description" rows="2" placeholder="What do you study together?" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm"></textarea>
                        <label class="block text-xs font-semibold text-uni-ink/70">Next meeting (optional)
                            <input type="datetime-local" name="next_meeting_at" class="mt-1 w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink text-sm">
                        </label>
                        <select name="university_id" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink text-sm">@foreach($universities as $u)<option value="{{ $u->id }}" @selected(auth()->user()->university_id===$u->id)>{{ $u->short_name ?: $u->name }}</option>@endforeach</select>
                        <label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="is_public" value="1" checked class="rounded text-uni-teal accent-uni-gold"> Public (anyone can join)
                            <button type="button" onclick="document.getElementById('pubinfo').classList.toggle('hidden')" aria-label="What does private mean?" class="w-4 h-4 rounded-full bg-uni-teal/10 text-uni-teal text-[10px] font-extrabold inline-flex items-center justify-center">i</button>
                        </label>
                        <p id="pubinfo" class="hidden text-xs text-uni-ink/70 leading-snug">Private groups don't show up in search or the list. There's no invite option yet, so for now it's just you.</p>
                        <button class="w-full bg-uni-gold text-uni-tealdeep font-extrabold py-2 rounded-full text-sm hover:bg-uni-golddark active:scale-95 transition-all">Create group</button>
                    </form>
                </div>
                @if($myGroups->count())
                    <div class="bg-uni-cream text-uni-ink rounded-[20px] p-4 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
                        <h2 class="font-extrabold mb-2">My groups</h2>
                        @foreach($myGroups as $mg)<div class="text-sm py-1.5 border-b border-uni-ink/10 last:border-0"><span class="font-semibold">{{ $mg->name }}</span> <span class="text-xs text-uni-ink/50">· {{ $mg->members_count }} members</span></div>@endforeach
                    </div>
                @endif
            </div>
        </div>
    @elseif($tab === 'questions')
        <div class="grid md:grid-cols-3 gap-4">
            <div class="md:col-span-2 space-y-3">
                @forelse($questions as $q)
                    <a href="{{ route('study.questions.show', $q) }}" class="uni-reveal block bg-uni-cream text-uni-ink rounded-[20px] p-4 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] hover:-translate-y-1 hover:shadow-[0_14px_30px_rgba(0,43,37,0.45)] transition-all duration-300" style="--i:{{ $loop->index % 8 }}">
                        <div class="font-extrabold">{{ $q->title }}</div>
                        <div class="text-xs text-uni-ink/70 mt-1">{{ $q->author->name }} · {{ $q->course ?: 'General' }} · {{ $q->created_at->diffForHumans() }}</div>
                        <div class="text-sm text-uni-ink/75 mt-1">{{ Str::limit($q->body, 140) }}</div>
                        <div class="flex items-center gap-3 text-xs mt-2">
                            <span class="font-bold text-uni-teal">💬 {{ $q->answers_count }} answers</span>
                            <span class="text-uni-ink/50">♥ {{ $q->like_count }}</span>
                            @if($q->isClosed())<span class="px-2 py-0.5 rounded-full bg-uni-ink/10 font-bold">Closed</span>@endif
                        </div>
                    </a>
                @empty
                    <div class="bg-uni-cream text-uni-ink rounded-[20px] p-8 text-center text-uni-ink/50 ring-1 ring-black/5">No questions yet — ask the first one!</div>
                @endforelse
                {{ $questions->links() }}
            </div>
            <div class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-4 h-fit ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
                <h2 class="font-extrabold mb-3">Ask a question</h2>
                <form method="POST" action="{{ route('study.questions.store') }}" class="space-y-2">
                    @csrf
                    <input name="title" required placeholder="Question title" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm">
                    <textarea name="body" rows="3" required placeholder="Details…" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm"></textarea>
                    <input name="course" placeholder="Course" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm">
                    <input name="subject" placeholder="Subject" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm">
                    <button class="w-full bg-uni-gold text-uni-tealdeep font-extrabold py-2 rounded-full text-sm hover:bg-uni-golddark active:scale-95 transition-all">Post question</button>
                </form>
            </div>
        </div>
    @else
        <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-3">
            @forelse($partners as $p)
                <div class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-4 text-center ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]" style="--i:{{ $loop->index % 8 }}">
                    <a href="{{ route('people.show', $p->username ?: $p->id) }}" class="w-16 h-16 mx-auto rounded-full bg-uni-teal text-uni-gold flex items-center justify-center font-bold text-lg overflow-hidden ring-2 ring-uni-gold/40 ring-offset-2 ring-offset-uni-cream">@if($p->avatar)<img src="{{ Storage::url($p->avatar) }}" class="w-full h-full object-cover">@else{{ $p->initials() }}@endif</a>
                    <a href="{{ route('people.show', $p->username ?: $p->id) }}" class="font-bold mt-2 block">{{ $p->name }}</a>
                    <div class="text-xs text-uni-ink/70">{{ $p->course }} · Year {{ $p->year_of_study }}</div>
                    <a href="{{ route('messages.to', $p->username ?: $p->id) }}" class="mt-3 inline-block px-4 py-1.5 rounded-full text-sm font-bold bg-uni-gold text-uni-tealdeep hover:bg-uni-golddark transition-colors">Message</a>
                </div>
            @empty
                <div class="col-span-3 bg-uni-cream text-uni-ink rounded-[20px] p-8 text-center text-uni-ink/50 ring-1 ring-black/5">No study partners found in your course yet.</div>
            @endforelse
        </div>
    @endif

    {{-- FAB --}}
    <button type="button" class="uni-fab" data-menu="uni-fab-menu" aria-label="Quick actions">＋</button>
    <div class="uni-fab-menu" id="uni-fab-menu">
        <a href="{{ route('study.index', ['tab' => 'groups']) }}">📚 Study groups</a>
        <a href="{{ route('study.index', ['tab' => 'questions']) }}">❓ Ask a question</a>
        <a href="{{ route('study.index', ['tab' => 'partners']) }}">🤝 Find partners</a>
    </div>
</x-app-layout>
