<x-app-layout>
    <x-slot:title>{{ $question->title }}</x-slot:title>
    <div class="max-w-2xl">
        <a href="{{ route('study.index', ['tab' => 'questions']) }}" class="text-sm text-uni-gold hover:underline">← All questions</a>
        <div class="bg-uni-cream text-uni-ink rounded-2xl p-5 mt-3">
            <h1 class="text-xl font-extrabold">{{ $question->title }}</h1>
            <div class="text-xs text-uni-ink/60 mt-1">{{ $question->author->name }} · {{ $question->author->university?->displayName() }} · {{ $question->course }} · {{ $question->created_at->diffForHumans() }}</div>
            <p class="mt-3 whitespace-pre-line text-uni-ink/85">{{ $question->body }}</p>
        </div>
        <h2 class="font-extrabold mt-6 mb-3">{{ $question->answers->count() }} Answers</h2>
        <div class="space-y-3">
            @foreach($question->answers as $a)
                <div class="bg-uni-cream text-uni-ink rounded-2xl p-4">
                    <div class="text-xs text-uni-ink/60"><strong>{{ $a->author->name }}</strong> · {{ $a->author->university?->displayName() }} · {{ $a->created_at->diffForHumans() }}</div>
                    <p class="mt-1.5 text-sm whitespace-pre-line">{{ $a->body }}</p>
                </div>
            @endforeach
        </div>
        <form method="POST" action="{{ route('study.answers.store', $question) }}" class="mt-5 bg-uni-cream text-uni-ink rounded-2xl p-4">
            @csrf
            <textarea name="body" rows="3" required placeholder="Your answer…" class="w-full rounded-xl border-uni-ink/15 text-sm"></textarea>
            <button class="mt-2 bg-uni-gold text-uni-tealdeep font-bold px-5 py-2 rounded-full text-sm">Post answer</button>
        </form>
    </div>
</x-app-layout>
