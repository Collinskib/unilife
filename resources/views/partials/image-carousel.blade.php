@php
    $images = array_values(array_filter($images ?? []));
    $video = $video ?? null;
    $poster = $poster ?? null;
    $title = $title ?? 'Gallery image';
    $statusLabel = $statusLabel ?? null;
    $slides = [];
    if ($video) {
        $slides[] = ['type' => 'video', 'url' => $video, 'poster' => $poster];
    }
    foreach ($images as $image) {
        $slides[] = ['type' => 'image', 'url' => $image];
    }
    $slideCount = count($slides);
@endphp

@if($slideCount)
    <div x-data="imageCarousel(@js($slides))" class="select-none">
        <div class="group relative overflow-hidden rounded-[24px] bg-uni-teallight shadow-[inset_0_1px_0_rgba(255,255,255,0.12)]" role="region" aria-roledescription="carousel" aria-label="{{ $title }} media">
            <div x-ref="track" class="uni-carousel-track hide-scrollbar flex overflow-x-auto snap-x snap-mandatory scroll-smooth" :class="dragging && 'cursor-grabbing'">
                @foreach($slides as $slide)
                    <div class="w-full flex-shrink-0 snap-center" role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $slideCount }}">
                        @if($slide['type'] === 'video')
                            <div class="relative h-72 md:h-[420px] w-full overflow-hidden bg-black">
                                <video src="{{ $slide['url'] }}" @if($slide['poster']) poster="{{ $slide['poster'] }}" @endif muted loop autoplay playsinline controls preload="metadata" class="h-full w-full object-cover"></video>
                                <span class="pointer-events-none absolute left-4 top-4 rounded-full bg-black/45 px-3 py-1 text-[10px] font-black uppercase tracking-widest text-white backdrop-blur">▶ Video cover</span>
                            </div>
                        @else
                            <button type="button" @click="openLightbox({{ $loop->index }})" class="uni-kenburns relative block h-72 md:h-[420px] w-full overflow-hidden cursor-zoom-in text-left" aria-label="Open image {{ $loop->iteration }} fullscreen">
                                <img src="{{ $slide['url'] }}" alt="{{ $title }} image {{ $loop->iteration }}" draggable="false" class="h-full w-full object-cover transition-opacity duration-200" :class="dragging && {{ $loop->index }} === current ? 'opacity-80' : 'opacity-100'">
                                <span class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/25 via-transparent to-black/10"></span>
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>

            @if($statusLabel)
                <div class="pointer-events-none absolute inset-0 z-20 flex items-center justify-center" style="background: repeating-linear-gradient(45deg, rgba(220, 38, 38, 0.2), rgba(220, 38, 38, 0.2) 10px, transparent 10px, transparent 20px);">
                    <span class="bg-red-600 text-white font-black tracking-widest uppercase px-6 py-2 rounded-full shadow-2xl -rotate-6">{{ $statusLabel }}</span>
                </div>
            @endif

            @if($slideCount > 1)
                <button type="button" @click.stop="previous()" :disabled="current === 0" class="absolute top-1/2 -translate-y-1/2 left-4 z-20 hidden md:flex h-11 w-11 items-center justify-center rounded-full bg-black/40 text-white backdrop-blur transition-all hover:bg-uni-gold hover:text-uni-tealdeep disabled:pointer-events-none disabled:opacity-0 opacity-0 group-hover:opacity-100 focus-visible:opacity-100" aria-label="Previous media">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <button type="button" @click.stop="next()" :disabled="current === images.length - 1" class="absolute top-1/2 -translate-y-1/2 right-4 z-20 hidden md:flex h-11 w-11 items-center justify-center rounded-full bg-black/40 text-white backdrop-blur transition-all hover:bg-uni-gold hover:text-uni-tealdeep disabled:pointer-events-none disabled:opacity-0 opacity-0 group-hover:opacity-100 focus-visible:opacity-100" aria-label="Next media">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </button>
                <div class="absolute bottom-4 inset-x-0 z-20 flex justify-center gap-2">
                    @foreach($slides as $slide)
                        <button type="button" @click="go({{ $loop->index }})" class="flex h-6 w-6 items-center justify-center" aria-label="Go to media {{ $loop->iteration }}" :aria-current="{{ $loop->index }} === current ? 'true' : 'false'"><span class="h-2 rounded-full bg-white/40 backdrop-blur transition-all duration-300" :class="{{ $loop->index }} === current ? 'w-6 bg-uni-gold shadow-[0_0_10px_rgba(245,184,0,0.65)]' : 'w-2 hover:bg-white/70'"></span></button>
                    @endforeach
                </div>
            @endif
            <p class="sr-only" aria-live="polite" x-text="'Media ' + (current + 1) + ' of ' + images.length"></p>
        </div>

        @if($slideCount > 1)
            <div class="hide-scrollbar mt-3 flex gap-2 overflow-x-auto px-1 pb-1" aria-label="Media thumbnails">
                @foreach($slides as $slide)
                    <button type="button" @click="go({{ $loop->index }})" class="uni-reveal relative h-16 w-16 shrink-0 overflow-hidden rounded-xl transition-all duration-300" :class="{{ $loop->index }} === current ? 'ring-2 ring-uni-gold opacity-100 shadow-lg shadow-uni-gold/20' : 'opacity-50 hover:opacity-100 ring-1 ring-black/10'" style="--i:{{ $loop->index }}" aria-label="Show media {{ $loop->iteration }}">
                        @if($slide['type'] === 'video')
                            <video src="{{ $slide['url'] }}" muted playsinline preload="metadata" class="h-full w-full object-cover"></video>
                            <span class="absolute inset-0 flex items-center justify-center bg-black/25 text-white drop-shadow">▶</span>
                        @else
                            <img src="{{ $slide['url'] }}" alt="" class="h-full w-full object-cover">
                        @endif
                    </button>
                @endforeach
            </div>
        @endif

        <dialog x-ref="lightbox" closedby="any" class="uni-gallery-dialog" @click="$event.target === $el && closeLightbox()" @close="lightboxClosed()" @keydown.arrow-left.prevent="moveLightbox(-1)" @keydown.arrow-right.prevent="moveLightbox(1)">
            <div class="relative flex h-full w-full items-center justify-center">
                <template x-if="images[lightboxIndex]?.type === 'video'">
                    <video :src="images[lightboxIndex]?.url" controls autoplay playsinline class="max-h-[90vh] max-w-[92vw] rounded-2xl object-contain shadow-2xl shadow-black/60"></video>
                </template>
                <template x-if="images[lightboxIndex]?.type !== 'video'">
                    <img :src="images[lightboxIndex]?.url" alt="{{ $title }} fullscreen image" class="max-h-[90vh] max-w-[92vw] rounded-2xl object-contain shadow-2xl shadow-black/60">
                </template>
                <button type="button" @click="closeLightbox()" class="absolute right-4 top-4 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white backdrop-blur transition-all hover:bg-uni-gold hover:text-uni-tealdeep" aria-label="Close fullscreen media">×</button>
                @if($slideCount > 1)
                    <button type="button" @click="moveLightbox(-1)" class="absolute left-4 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white backdrop-blur transition-all hover:bg-uni-gold hover:text-uni-tealdeep" aria-label="Previous fullscreen media">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button type="button" @click="moveLightbox(1)" class="absolute right-4 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white backdrop-blur transition-all hover:bg-uni-gold hover:text-uni-tealdeep" aria-label="Next fullscreen media">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                    <div class="absolute bottom-5 left-1/2 -translate-x-1/2 rounded-full bg-white/10 px-4 py-1.5 text-xs font-bold text-white backdrop-blur"><span x-text="lightboxIndex + 1"></span> / {{ $slideCount }}</div>
                @endif
            </div>
        </dialog>
    </div>
@else
    <div class="flex h-72 md:h-[420px] items-center justify-center overflow-hidden rounded-[24px] bg-uni-teallight text-uni-gold/60">
        <svg class="h-20 w-20" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Z"/></svg>
    </div>
@endif
