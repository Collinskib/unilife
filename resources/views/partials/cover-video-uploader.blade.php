@php
    $existingVideo = $existingVideo ?? null;
    $label = $label ?? 'Short cover video';
@endphp

<div x-data="coverVideoUploader(@js(['existing' => $existingVideo]))" class="space-y-2">
    <div class="flex items-center justify-between gap-3">
        <label class="text-sm font-bold">{{ $label }} <span class="font-normal text-uni-ink/50">(optional · max 10 seconds)</span></label>
        <span x-show="url" x-cloak class="rounded-full bg-uni-teal/10 px-2.5 py-1 text-[10px] font-black uppercase tracking-widest text-uni-teal">Video cover</span>
    </div>

    <input x-ref="input" type="file" name="cover_video" accept="video/mp4,video/quicktime,video/webm" class="hidden" @change="changed($event)">
    <input type="hidden" name="cover_video_duration" :value="duration">
    <input type="hidden" name="remove_cover_video" :value="removed ? '1' : '0'">
    <x-input-error :messages="$errors->get('cover_video')" />
    <x-input-error :messages="$errors->get('cover_video_duration')" />

    <div
        role="button"
        tabindex="0"
        @click="browse()"
        @keydown.enter.prevent="browse()"
        @keydown.space.prevent="browse()"
        class="group relative flex h-40 cursor-pointer items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed transition-all bg-black/5"
        :class="url ? 'border-transparent' : 'border-uni-teal/30 hover:border-uni-gold'"
    >
        <template x-if="url">
            <video :src="url" muted loop autoplay playsinline class="absolute inset-0 h-full w-full object-cover"></video>
        </template>
        <template x-if="url">
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-black/10"></div>
        </template>
        <div class="relative z-10 flex flex-col items-center px-4 text-center" :class="url && 'text-white drop-shadow-lg'">
            <div class="flex h-12 w-12 items-center justify-center rounded-full shadow-lg transition-transform duration-300 group-hover:scale-110" :class="url ? 'bg-uni-gold text-uni-tealdeep' : 'bg-uni-teal text-uni-gold'">
                <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.53.85l10.2-6.5a1 1 0 0 0 0-1.7L9.53 4.65A1 1 0 0 0 8 5.5Z"/></svg>
            </div>
            <p class="mt-3 text-sm font-extrabold" x-text="url ? 'Tap to replace video' : 'Add a short video cover'"></p>
            <p class="mt-1 text-xs" :class="url ? 'text-white/75' : 'text-uni-ink/50'">MP4, MOV or WebM · up to 20MB · best at 6–10 seconds</p>
        </div>
    </div>

    <div class="flex items-center gap-3" x-show="url" x-cloak>
        <button type="button" @click="clear()" class="text-xs font-bold text-red-700 underline">Remove video</button>
        <span class="text-xs text-uni-ink/50" x-show="duration" x-text="`${Number(duration).toFixed(1)}s selected`"></span>
    </div>
    <p x-show="message" x-text="message" x-cloak class="text-xs font-bold text-red-700"></p>
</div>
