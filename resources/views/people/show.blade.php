<x-app-layout>
    <x-slot:title>{{ $person->name }}</x-slot:title>
    <div class="max-w-3xl">
        <div class="bg-uni-cream text-uni-ink rounded-2xl overflow-hidden shadow-lg">
            <div class="h-32 md:h-44 bg-gradient-to-r from-uni-teallight to-uni-teal relative group">
                @if($person->cover_photo)<img src="{{ Storage::url($person->cover_photo) }}" class="w-full h-full object-cover">@endif
                @if($person->id === auth()->id())
                    <form method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data" id="coverform" class="absolute bottom-2 right-2">
                        @csrf @method('PATCH')
                        <input type="file" name="cover_photo" accept="image/*" class="hidden" id="coverfile" data-crop data-crop-aspect="3">
                        <label for="coverfile" class="cursor-pointer inline-flex items-center gap-1.5 bg-black/55 hover:bg-black/70 text-white text-xs font-bold px-3 py-1.5 rounded-full backdrop-blur transition" title="Change cover photo">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Z"/></svg>
                            {{ $person->cover_photo ? 'Edit cover' : 'Add cover' }}
                        </label>
                    </form>
                @endif
            </div>
            <div class="px-5 pb-5 -mt-10 relative">
                <div class="flex items-end gap-4">
                    <div class="w-24 h-24 rounded-2xl bg-uni-teal text-uni-gold border-4 border-uni-cream flex items-center justify-center text-2xl font-extrabold overflow-hidden shrink-0">
                        @if($person->avatar)<img src="{{ Storage::url($person->avatar) }}" class="w-full h-full object-cover">@else{{ $person->initials() }}@endif
                    </div>
                    <div class="pb-1 flex-1">
                        <h1 class="text-xl md:text-2xl font-extrabold leading-tight">{{ $person->name }} @if($person->is_verified)<span class="text-uni-golddark" title="Verified">✓</span>@endif</h1>
                        <div class="text-sm text-uni-ink/60">{{ $person->username ? '@'.$person->username : '' }}</div>
                    </div>
                </div>
                <div class="mt-4 space-y-1 text-sm text-uni-ink/75">
                    @if($person->university)<div>🏛️ {{ $person->university->name }}{{ $person->campus ? ' · '.$person->campus->name : '' }}</div>@endif
                    @if($person->course)<div>🎓 {{ $person->course }}{{ $person->year_of_study ? ' · Year '.$person->year_of_study : '' }}</div>@endif
                    @if($person->county)<div>📍 {{ $person->county->name }} County</div>@endif
                    @if($person->bio)<p class="pt-1">{{ $person->bio }}</p>@endif
                    @if($person->fun_fact)<div class="pt-1 italic">✨ Fun fact: {{ $person->fun_fact }}</div>@endif
                    @if($person->interests)<div class="pt-1">💛 {{ $person->interests }}</div>@endif
                </div>
                <div class="mt-4 flex items-center gap-5 text-sm">
                    <span><strong>{{ $person->followers_count }}</strong> followers</span>
                    <span><strong>{{ $person->following_count }}</strong> following</span>
                    @if($mutual)<span class="text-uni-ink/50">{{ $mutual }} mutual</span>@endif
                </div>
                @if($person->id !== auth()->id())
                    <div class="mt-4 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('people.follow', $person) }}">@csrf
                            <button class="px-5 py-2 rounded-full text-sm font-bold {{ $isFollowing ? 'bg-uni-teal text-uni-gold border border-uni-gold/40' : 'bg-uni-gold text-uni-tealdeep' }}">{{ $isFollowing ? 'Following' : 'Follow' }}</button>
                        </form>
                        <a href="{{ route('messages.to', $person->username ?: $person->id) }}" class="px-5 py-2 rounded-full text-sm font-semibold border border-uni-ink/20">Message</a>
                        <form method="POST" action="{{ route('people.block', $person) }}">@csrf
                            <button class="px-4 py-2 rounded-full text-sm font-semibold text-red-600 border border-red-200">{{ $hasBlocked ? 'Unblock' : 'Block' }}</button>
                        </form>
                    </div>
                    <form method="POST" action="{{ route('reports.store') }}" class="mt-3">@csrf
                        <input type="hidden" name="reportable_type" value="user"><input type="hidden" name="reportable_id" value="{{ $person->id }}"><input type="hidden" name="reason" value="Inappropriate behaviour">
                        <button class="text-xs text-uni-ink/40 hover:text-red-500 underline">Report user</button>
                    </form>
                @else
                    <div class="mt-4 flex gap-2">
                        <a href="{{ route('profile.edit') }}" class="px-5 py-2 rounded-full text-sm font-bold bg-uni-gold text-uni-tealdeep">Edit profile</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="px-5 py-2 rounded-full text-sm font-semibold border border-uni-ink/20">Log out</button></form>
                    </div>
                @endif
            </div>
        </div>

        {{-- Stories --}}
        @if($stories->isNotEmpty() || $person->id === auth()->id())
            <div class="mt-6">
                <div class="flex items-center justify-between mb-2">
                    <h2 class="font-extrabold">Stories <span class="text-xs font-normal text-uni-ink/50">(disappear after 24h)</span></h2>
                </div>
                <div class="flex gap-3 overflow-x-auto pb-2">
                    @if($person->id === auth()->id())
                        <form method="POST" action="{{ route('stories.store') }}" enctype="multipart/form-data" class="shrink-0" id="storyform">
                            @csrf
                            <input type="hidden" name="media_type" id="storytype" value="image">
                            <label class="flex flex-col items-center gap-1 cursor-pointer group">
                                <span class="w-16 h-16 rounded-full bg-uni-cream border-2 border-dashed border-uni-ink/25 flex items-center justify-center text-2xl text-uni-ink/40 group-hover:border-uni-gold group-hover:text-uni-golddark transition">+</span>
                                <span class="text-[11px] font-semibold text-uni-ink/60">Your story</span>
                                <input type="file" name="media" accept="image/*" class="hidden" data-crop data-crop-aspect="0.5625" id="storyimg">
                                <input type="file" name="media" accept="video/*" class="hidden" id="storyvid">
                            </label>
                        </form>
                    @endif
                    @foreach($stories as $st)
                        <button type="button" class="storyopen shrink-0 flex flex-col items-center gap-1" data-media="{{ $st->mediaUrl() }}" data-type="{{ $st->media_type }}">
                            <span class="w-16 h-16 rounded-full p-[3px] bg-gradient-to-tr from-uni-golddark via-uni-gold to-uni-teal">
                                <span class="block w-full h-full rounded-full bg-uni-cream p-[2px] overflow-hidden">
                                    @if($person->avatar)<img src="{{ Storage::url($person->avatar) }}" class="w-full h-full rounded-full object-cover" alt="">@else<span class="w-full h-full rounded-full bg-uni-teal text-uni-gold flex items-center justify-center text-xs font-bold">{{ $person->initials() }}</span>@endif
                                </span>
                            </span>
                            <span class="text-[11px] font-semibold text-uni-ink/60">{{ $st->created_at->diffForHumans(short: true) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Composer (own profile) --}}
        @if($person->id === auth()->id())
            <form method="POST" action="{{ route('posts.store') }}" enctype="multipart/form-data" class="mt-6 bg-uni-cream text-uni-ink rounded-2xl p-4 shadow-lg">
                @csrf
                <textarea name="body" rows="3" maxlength="5000" placeholder="What's on your mind, {{ explode(' ', $person->name)[0] }}?" class="w-full rounded-xl border-uni-ink/15 text-sm"></textarea>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <label class="text-sm font-bold text-uni-teal cursor-pointer hover:underline">📷 Photos
                        <input type="file" name="images[]" accept="image/*" multiple class="hidden" data-crop data-crop-aspect="0.8">
                    </label>
                    <label class="text-sm font-bold text-uni-teal cursor-pointer hover:underline">🎬 Video
                        <input type="file" name="video" accept="video/*" class="hidden">
                    </label>
                    <button class="ml-auto bg-uni-gold text-uni-tealdeep font-bold px-5 py-2 rounded-full text-sm">Post</button>
                </div>
            </form>
        @endif

        {{-- Posts --}}
        <div class="mt-6 space-y-4">
            @forelse($posts as $post)
                <article class="bg-uni-cream text-uni-ink rounded-2xl p-4 md:p-5 shadow-lg">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('people.show', $post->user->username ?: $post->user->id) }}" class="w-10 h-10 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center text-xs font-bold overflow-hidden shrink-0">@if($post->user->avatar)<img src="{{ Storage::url($post->user->avatar) }}" class="w-full h-full object-cover">@else{{ $post->user->initials() }}@endif</a>
                        <div class="flex-1 min-w-0">
                            <a href="{{ route('people.show', $post->user->username ?: $post->user->id) }}" class="font-bold text-sm hover:text-uni-teal">{{ $post->user->name }}</a>
                            <div class="text-[11px] text-uni-ink/50">{{ $post->created_at->diffForHumans() }}</div>
                        </div>
                        @if($post->user_id === auth()->id() || auth()->user()->role === 'admin')
                            <form method="POST" action="{{ route('posts.destroy', $post) }}" onsubmit="return confirm('Delete this post?')">@csrf @method('DELETE')
                                <button class="text-uni-ink/30 hover:text-red-600 text-lg leading-none" title="Delete">×</button>
                            </form>
                        @endif
                    </div>
                    @if($post->body)<p class="mt-3 text-sm whitespace-pre-line">{{ $post->body }}</p>@endif
                    @if($post->images)
                        <div class="mt-3 grid {{ count($post->images) > 1 ? 'grid-cols-2' : 'grid-cols-1' }} gap-1.5 rounded-xl overflow-hidden">
                            @foreach($post->images as $img)
                                <a href="{{ $post->imageUrl($img) }}" target="_blank"><img src="{{ $post->imageUrl($img) }}" class="w-full {{ count($post->images) > 1 ? 'aspect-square' : 'max-h-[480px]' }} object-cover" loading="lazy"></a>
                            @endforeach
                        </div>
                    @endif
                    @if($post->video)
                        <video src="{{ Storage::url($post->video) }}" controls playsinline class="mt-3 w-full max-h-[480px] rounded-xl bg-black"></video>
                    @endif
                    <div class="mt-3 pt-3 border-t border-uni-ink/10 flex items-center gap-4">
                        <form method="POST" action="{{ route('posts.like', $post) }}">@csrf
                            <button class="text-sm font-bold {{ $likedIds->has($post->id) ? 'text-uni-golddark' : 'text-uni-ink/50 hover:text-uni-golddark' }}">{{ $likedIds->has($post->id) ? '♥' : '♡' }} {{ $post->likes_count }}</button>
                        </form>
                        <span class="text-sm text-uni-ink/50 font-semibold">💬 {{ $post->comments->count() }}</span>
                    </div>
                    @if($post->comments->isNotEmpty())
                        <div class="mt-2 space-y-1.5">
                            @foreach($post->comments->take(3) as $c)
                                <div class="text-sm flex gap-2">
                                    <span class="font-bold shrink-0">{{ $c->user->name }}:</span>
                                    <span class="flex-1">{{ $c->body }}</span>
                                    @if($c->user_id === auth()->id() || auth()->user()->role === 'admin')
                                        <form method="POST" action="{{ route('posts.comments.destroy', [$post, $c]) }}" class="shrink-0">@csrf @method('DELETE')<button class="text-uni-ink/30 hover:text-red-600 text-xs">×</button></form>
                                    @endif
                                </div>
                            @endforeach
                            @if($post->comments->count() > 3)<div class="text-xs text-uni-ink/40">+{{ $post->comments->count() - 3 }} more</div>@endif
                        </div>
                    @endif
                    <form method="POST" action="{{ route('posts.comments.store', $post) }}" class="mt-2 flex gap-2">@csrf
                        <input name="body" maxlength="1000" placeholder="Write a comment…" class="flex-1 rounded-full border-uni-ink/15 text-xs px-3 py-1.5" required>
                        <button class="text-xs font-bold text-uni-teal">Post</button>
                    </form>
                </article>
            @empty
                <div class="text-center py-10 text-uni-ink/40 text-sm">{{ $person->id === auth()->id() ? 'No posts yet — share your first update above!' : 'No posts yet.' }}</div>
            @endforelse
            <div>{{ $posts->links() }}</div>
        </div>

        @if($events->count())
            <h2 class="font-extrabold mt-6 mb-3">Their events</h2>
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach($events as $e)
                    <a href="{{ route('events.show', $e) }}" class="bg-uni-cream text-uni-ink rounded-2xl p-4 hover:shadow-lg transition">
                        <div class="font-bold">{{ $e->title }}</div>
                        <div class="text-xs text-uni-ink/60 mt-1">{{ $e->starts_at->format('D, j M · g:i A') }} · {{ $e->venue }}</div>
                    </a>
                @endforeach
            </div>
        @endif

        @if($listings->count())
            <h2 class="font-extrabold mt-6 mb-3">Selling</h2>
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach($listings as $l)
                    <a href="{{ route('listings.show', $l) }}" class="bg-uni-cream text-uni-ink rounded-2xl p-4 hover:shadow-lg transition">
                        <div class="font-bold">{{ $l->title }}</div>
                        <div class="text-sm text-uni-golddark font-bold mt-1">KSh {{ number_format($l->price) }}</div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Story viewer --}}
    <dialog id="storyviewer" class="rounded-2xl overflow-hidden bg-black p-0 w-[94vw] max-w-sm">
        <div class="relative">
            <div id="storymedia" class="w-full" style="max-height:80vh;background:#000"></div>
            <div class="absolute top-0 inset-x-0 h-1 bg-white/25"><div id="storybar" class="h-full bg-uni-gold" style="width:0%"></div></div>
            <div class="absolute top-3 inset-x-3 flex items-center justify-between text-white text-sm font-bold drop-shadow">
                <span>{{ $person->name }}</span>
                <button type="button" id="storyclose" class="w-8 h-8 rounded-full bg-black/40 text-lg leading-none">×</button>
            </div>
        </div>
    </dialog>
    <style>#storyviewer::backdrop{background:rgba(0,0,0,.85)}</style>
    <script>
        // Story form: pick image (cropped) or video, then auto-submit.
        (function () {
            var f = document.getElementById('storyform');
            if (!f) return;
            var img = document.getElementById('storyimg'), vid = document.getElementById('storyvid'), type = document.getElementById('storytype');
            img.addEventListener('change', function () {
                if (!img.files.length) return;
                vid.value = ''; type.value = 'image';
                // Only submit once the cropper has finished rewriting the file
                // (it sets data-done and re-dispatches change).
                if (img.dataset.done) f.submit();
            });
            vid.addEventListener('change', function () {
                if (!vid.files.length) return;
                img.value = ''; type.value = 'video'; f.submit();
            });
        })();

        // Story viewer: click a story circle to open media full-screen-ish.
        (function () {
            var dlg = document.getElementById('storyviewer');
            if (!dlg) return;
            var media = document.getElementById('storymedia'), bar = document.getElementById('storybar'), t = null;
            document.querySelectorAll('.storyopen').forEach(function (b) {
                b.addEventListener('click', function () {
                    media.innerHTML = '';
                    if (b.dataset.type === 'video') {
                        var v = document.createElement('video');
                        v.src = b.dataset.media; v.controls = true; v.autoplay = true; v.playsInline = true;
                        v.className = 'w-full'; media.appendChild(v);
                    } else {
                        var i = document.createElement('img');
                        i.src = b.dataset.media; i.className = 'w-full object-contain'; media.appendChild(i);
                    }
                    bar.style.transition = 'none'; bar.style.width = '0%';
                    requestAnimationFrame(function () { bar.style.transition = 'width 5s linear'; bar.style.width = '100%'; });
                    if (!dlg.open) dlg.showModal();
                });
            });
            document.getElementById('storyclose').addEventListener('click', function () { dlg.close(); });
            dlg.addEventListener('close', function () { clearInterval(t); media.innerHTML = ''; });
        })();
    </script>
    <script>
        // Auto-submit the cover form once the cropper finishes rewriting the file.
        var cf = document.getElementById('coverfile');
        if (cf) cf.addEventListener('change', function () {
            if (cf.files.length && cf.dataset.done) document.getElementById('coverform').submit();
        });
    </script>
    @include('partials.cropper')
</x-app-layout>
