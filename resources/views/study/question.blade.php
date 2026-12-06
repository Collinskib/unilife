<x-app-layout>
    <x-slot:title>{{ $question->title }}</x-slot:title>
    @php($user = auth()->user())
    <div class="max-w-3xl">
        <a href="{{ route('study.index', ['tab' => 'questions']) }}" class="text-sm text-uni-gold hover:underline">← All questions</a>

        @if($question->isClosed())
            <div class="mt-3 bg-uni-ink/10 border border-uni-ink/15 text-uni-ink/70 rounded-2xl px-4 py-2.5 text-sm font-semibold">🔒 This question is closed — no new answers can be posted.</div>
        @endif

        {{-- Question --}}
        <div class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-4 sm:p-5 mt-3 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] flex gap-4">
            <div class="flex flex-col items-center gap-1 shrink-0 w-12 uni-vote">
                <form method="POST" action="{{ route('study.questions.like', $question) }}">
                    @csrf
                    <button class="w-9 h-9 rounded-lg flex items-center justify-center text-lg transition {{ $question->likes->contains('id', $user->id) ? 'bg-uni-gold text-uni-tealdeep uni-heart-pop' : 'bg-uni-ink/5 text-uni-ink/50 hover:bg-uni-ink/10' }}" title="Like this question">♥</button>
                </form>
                <div class="text-sm font-extrabold">{{ $question->like_count }}</div>
            </div>
            <div class="flex-1 min-w-0">
                <h1 class="text-xl font-extrabold">{{ $question->title }}</h1>
                <div class="text-xs text-uni-ink/60 mt-1">{{ $question->author->name }} · {{ $question->author->university?->displayName() }} · {{ $question->course ?: 'General' }} · {{ $question->created_at->diffForHumans() }}</div>
                <p class="mt-3 whitespace-pre-line text-uni-ink/85">{{ $question->body }}</p>
                @if($question->user_id === $user->id)
                    <form method="POST" action="{{ route('study.questions.close', $question) }}" class="mt-4">
                        @csrf
                        <button class="px-4 py-1.5 rounded-full text-xs font-bold border {{ $question->isClosed() ? 'border-uni-teal text-uni-teal' : 'border-uni-ink/20 text-uni-ink/60' }}">
                            {{ $question->isClosed() ? 'Reopen question' : 'Close question' }}
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <h2 class="font-extrabold mt-6 mb-3 text-white tracking-tight">{{ $question->answers->count() }} Answers <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h2>
        <div class="space-y-3">
            @forelse($question->answers as $a)
                @php($myDir = (int) ($a->votes->firstWhere('id', $user->id)?->pivot?->direction ?? 0))
                <div class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-4 sm:p-5 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] flex gap-4" style="--i:{{ $loop->index % 8 }}">
                    <div class="flex flex-col items-center rounded-2xl bg-black/5 px-1 py-1.5 shrink-0 w-12 uni-vote">
                        <form method="POST" action="{{ route('study.answers.upvote', $a) }}">
                            @csrf
                            <button class="w-9 h-8 rounded-lg flex items-center justify-center transition {{ $myDir === 1 ? 'text-uni-golddark' : 'text-uni-ink/40 hover:text-uni-ink/70' }}" title="Upvote this answer">▲</button>
                        </form>
                        <div class="text-sm font-extrabold {{ $a->upvote_count - $a->downvote_count < 0 ? 'text-red-600' : '' }}">{{ $a->upvote_count - $a->downvote_count }}</div>
                        <form method="POST" action="{{ route('study.answers.downvote', $a) }}">
                            @csrf
                            <button class="w-9 h-8 rounded-lg flex items-center justify-center transition {{ $myDir === -1 ? 'text-red-600' : 'text-uni-ink/40 hover:text-uni-ink/70' }}" title="Downvote this answer">▼</button>
                        </form>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-xs text-uni-ink/60"><strong>{{ $a->author->name }}</strong> · {{ $a->author->university?->displayName() }} · {{ $a->created_at->diffForHumans() }}</div>
                        <p class="mt-1.5 text-sm whitespace-pre-line">{{ $a->body }}</p>
                    </div>
                </div>
            @empty
                <div class="bg-uni-cream text-uni-ink rounded-2xl p-8 text-center text-uni-ink/50">No answers yet — be the first!</div>
            @endforelse
        </div>

        @unless($question->isClosed())
            <form method="POST" action="{{ route('study.answers.store', $question) }}" class="mt-5 uni-reveal bg-uni-cream text-uni-ink rounded-[20px] p-4 ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
                @csrf
                <textarea name="body" rows="3" required placeholder="Your answer…" class="w-full rounded-xl bg-black/5 border-none focus:ring-2 focus:ring-uni-gold text-uni-ink placeholder-uni-ink/40 text-sm"></textarea>
                <button class="mt-2 bg-uni-gold text-uni-tealdeep font-extrabold px-5 py-2 rounded-full text-sm hover:bg-uni-golddark active:scale-95 transition-all">Post answer</button>
            </form>
        @endunless
    </div>
</x-app-layout>
