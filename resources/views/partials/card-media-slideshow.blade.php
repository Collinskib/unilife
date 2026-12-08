@php
    $images = array_values(array_filter($images ?? []));
    $video = $video ?? null;
    $slides = [];
    if ($video) {
        $slides[] = ['type' => 'video', 'url' => $video];
    }
    foreach (array_slice($images, 0, 5) as $image) {
        $slides[] = ['type' => 'image', 'url' => $image];
    }
@endphp

@if(count($slides))
    <div x-data="cardMediaSlideshow(@js($slides))" class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        @foreach($slides as $slide)
            <div class="absolute inset-0 transition-opacity duration-700 ease-out" :style="{ opacity: current === {{ $loop->index }} ? 1 : 0 }">
                @if($slide['type'] === 'video')
                    <video src="{{ $slide['url'] }}" muted loop autoplay playsinline preload="metadata" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-110"></video>
                @else
                    <img src="{{ $slide['url'] }}" alt="" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-110">
                @endif
            </div>
        @endforeach
        @if(count($slides) > 1)
            <div class="absolute left-1/2 top-2 z-10 flex -translate-x-1/2 gap-1 rounded-full bg-black/25 px-1.5 py-1 backdrop-blur-sm">
                @foreach($slides as $slide)
                    <span class="h-1.5 rounded-full transition-all duration-300" :class="current === {{ $loop->index }} ? 'w-3 bg-uni-gold' : 'w-1.5 bg-white/60'"></span>
                @endforeach
            </div>
        @endif
    </div>
@endif
