<x-app-layout>
    <x-slot:title>Help &amp; Support</x-slot:title>

    <div class="max-w-2xl mx-auto">
        <h1 class="text-2xl font-extrabold text-white tracking-tight mb-1">Help &amp; Support <span class="block w-12 h-1.5 bg-uni-gold rounded-full shadow-[0_0_12px_rgba(245,184,0,0.4)] mt-1.5 uni-draw"></span></h1>

        <div class="space-y-3">
            <details class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] px-5 py-4 group ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
                <summary class="font-bold cursor-pointer list-none flex items-center justify-between">How do I join an event? <span class="text-uni-golddark group-open:rotate-45 transition">＋</span></summary>
                <p class="text-sm text-uni-ink/70 mt-2">Open Events, find something happening on your campus, and tap <b>I'm going</b>. The event chat unlocks once you've joined.</p>
            </details>
            <details class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] px-5 py-4 group ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
                <summary class="font-bold cursor-pointer list-none flex items-center justify-between">How do I sell something? <span class="text-uni-golddark group-open:rotate-45 transition">＋</span></summary>
                <p class="text-sm text-uni-ink/70 mt-2">Go to Sell in the menu, pick Marketplace, Services or Housing, then tap the create button. Add photos and a fair price — buyers can message you directly.</p>
            </details>
            <details class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] px-5 py-4 group ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
                <summary class="font-bold cursor-pointer list-none flex items-center justify-between">How do I find housing near campus? <span class="text-uni-golddark group-open:rotate-45 transition">＋</span></summary>
                <p class="text-sm text-uni-ink/70 mt-2">Open Housing from the menu to browse rooms, bedsitters and apartments posted by landlords near your university. Filter by area and price.</p>
            </details>
            <details class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] px-5 py-4 group ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
                <summary class="font-bold cursor-pointer list-none flex items-center justify-between">How do I message someone? <span class="text-uni-golddark group-open:rotate-45 transition">＋</span></summary>
                <p class="text-sm text-uni-ink/70 mt-2">Visit a person's profile and tap Message, or open Messages to see existing chats. Event chats unlock after you join the event.</p>
            </details>
            <details class="uni-reveal bg-uni-cream text-uni-ink rounded-[20px] px-5 py-4 group ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)]">
                <summary class="font-bold cursor-pointer list-none flex items-center justify-between">How do I report a problem? <span class="text-uni-golddark group-open:rotate-45 transition">＋</span></summary>
                <p class="text-sm text-uni-ink/70 mt-2">Use the report option on posts, listings, people or messages. Our team reviews every report. You can also email us through the contact details on the <a href="{{ route('privacy') }}" class="underline">privacy page</a>.</p>
            </details>
        </div>

        <div class="mt-8 uni-reveal bg-white/5 border border-white/10 rounded-[20px] p-5 text-center backdrop-blur">
            <p class="text-sm text-white/70">Still stuck? Check the <a href="{{ route('terms') }}" class="text-uni-gold underline">terms</a> or visit your university's community page for campus-specific info.</p>
        </div>
    </div>
</x-app-layout>
