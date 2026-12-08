@php
    $inputName = $inputName ?? 'images';
    $label = $label ?? 'Photos';
    $existingImages = $existingImages ?? [];
    $uploaderConfig = [
        'inputName' => $inputName,
        'max' => $maxImages ?? 5,
        'existing' => $existingImages,
    ];
@endphp

<div x-data="imageUploader(@js($uploaderConfig))" class="space-y-3">
    <div class="flex items-center justify-between gap-3">
        <label class="text-sm font-bold">{{ $label }} <span class="font-normal text-uni-ink/50">(max {{ $maxImages ?? 5 }})</span></label>
        <span class="text-[11px] font-bold uppercase tracking-widest text-uni-ink/40" x-show="items.length" x-cloak><span x-text="items.length"></span>/{{ $maxImages ?? 5 }}</span>
    </div>

    <input x-ref="input" type="file" name="{{ $inputName }}[]" accept="image/jpeg,image/png,image/webp" multiple class="hidden" @change="inputChanged($event)">
    <input type="hidden" name="cover_key" disabled :disabled="false" :value="coverKeyValue()">
    <template x-for="item in items" :key="'kept-' + item.id">
        <input type="hidden" name="kept_images[]" :value="item.path" :disabled="item.kind !== 'existing'">
    </template>

    <div
        role="button"
        tabindex="0"
        @click="browse()"
        @keydown.enter.prevent="browse()"
        @keydown.space.prevent="browse()"
        @dragover.prevent="dragging = true"
        @dragleave.prevent="dragging = false"
        @drop.prevent="dropped($event)"
        class="border-2 border-dashed rounded-2xl p-8 text-center cursor-pointer transition-colors bg-black/5"
        :class="dragging ? 'border-uni-gold bg-uni-gold/10 scale-[1.01]' : 'border-uni-teal/30 hover:border-uni-gold'"
    >
        <div class="mx-auto w-14 h-14 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center shadow-lg shadow-uni-teal/20 transition-transform duration-300" :class="dragging && 'scale-110 rotate-3'">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
        </div>
        <p class="mt-4 text-sm font-extrabold text-uni-ink">Drag &amp; drop images here, or click to browse</p>
        <p class="mt-1 text-xs text-uni-ink/50">JPEG, PNG or WebP · up to 5MB each · tap the star to choose the cover</p>
    </div>

    <p x-show="message" x-text="message" x-cloak class="text-xs font-bold text-red-700"></p>
    <x-input-error :messages="$errors->get($inputName)" />
    <x-input-error :messages="$errors->get($inputName.'.*')" />

    <div class="flex flex-wrap gap-3" x-show="items.length" x-cloak>
        <template x-for="(item, index) in items" :key="item.id">
            <div class="uni-reveal relative w-20 h-20 rounded-xl overflow-hidden transition-all duration-300 group" :class="item.cover ? 'ring-2 ring-uni-gold shadow-lg shadow-uni-gold/20' : 'ring-2 ring-transparent hover:ring-uni-gold/70'" :style="`--i:${index}`">
                <img :src="item.url" alt="" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-black/10 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                <button type="button" @click.stop="remove(item)" class="absolute top-1 right-1 w-6 h-6 rounded-full bg-red-600 text-white text-xs font-black flex items-center justify-center shadow-lg hover:scale-110 active:scale-95 transition-transform" :aria-label="'Remove image ' + (index + 1)">×</button>
                <button type="button" @click.stop="makeCover(item)" class="absolute bottom-1 left-1 w-6 h-6 rounded-full text-sm flex items-center justify-center shadow-lg transition-all active:scale-95" :class="item.cover ? 'bg-uni-gold text-uni-tealdeep scale-110' : 'bg-black/50 text-white/80 hover:bg-uni-gold hover:text-uni-tealdeep'" :aria-label="'Make image ' + (index + 1) + ' the cover'">★</button>
                <span x-show="item.cover" class="absolute bottom-1 right-1 rounded-full bg-uni-gold text-uni-tealdeep px-2 py-0.5 text-[9px] font-black uppercase tracking-wider shadow">Cover</span>
            </div>
        </template>
    </div>
</div>
