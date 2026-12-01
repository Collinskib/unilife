<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>UniLife — Connect. Discover. Belong.</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-uni-teal text-white min-h-screen flex flex-col">
    <header class="max-w-5xl w-full mx-auto flex items-center justify-between px-5 py-5">
        <div class="flex items-center gap-2.5">
            <span class="w-10 h-10 rounded-2xl bg-uni-gold flex items-center justify-center">
                <svg class="w-6 h-6 text-uni-tealdeep" fill="currentColor" viewBox="0 0 24 24"><path d="M12 3 1 9l11 6 9-4.91V17h2V9L12 3z"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg>
            </span>
            <span class="text-xl font-extrabold">Uni<span class="text-uni-gold">Life</span></span>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('login') }}" class="text-sm font-semibold text-white/80 hover:text-uni-gold">Log in</a>
            <a href="{{ route('register') }}" class="text-sm font-bold bg-uni-gold text-uni-tealdeep px-4 py-2 rounded-full hover:bg-uni-golddark transition">Join now</a>
        </div>
    </header>
    <main class="flex-1 flex items-center">
        <div class="max-w-5xl w-full mx-auto px-5 py-10 grid md:grid-cols-2 gap-10 items-center">
            <div>
                <p class="text-uni-gold font-bold text-sm uppercase tracking-widest mb-3">For Kenyan university students</p>
                <h1 class="text-4xl md:text-5xl font-extrabold leading-tight">Connect. Discover. <span class="text-uni-gold">Belong.</span></h1>
                <p class="mt-4 text-white/75 leading-relaxed">Find your people, never miss a campus event, buy and sell within your university, and study smarter — all in one app built for student life in Kenya.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="bg-uni-gold text-uni-tealdeep font-extrabold px-7 py-3 rounded-full text-lg hover:bg-uni-golddark transition">Get started — it's free</a>
                    <a href="{{ route('login') }}" class="border border-white/25 font-semibold px-7 py-3 rounded-full text-lg hover:border-uni-gold hover:text-uni-gold transition">Log in</a>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div class="bg-uni-cream text-uni-ink rounded-2xl p-4 shadow-xl"><div class="text-2xl mb-1">🎉</div><div class="font-extrabold text-sm">Campus Events</div><p class="text-xs text-uni-ink/60 mt-1">RSVP to parties, seminars & sports days.</p></div>
                <div class="bg-uni-cream text-uni-ink rounded-2xl p-4 shadow-xl mt-6"><div class="text-2xl mb-1">🧑‍🤝‍🧑</div><div class="font-extrabold text-sm">Find People</div><p class="text-xs text-uni-ink/60 mt-1">Meet students in your course & uni.</p></div>
                <div class="bg-uni-cream text-uni-ink rounded-2xl p-4 shadow-xl"><div class="text-2xl mb-1">🛍️</div><div class="font-extrabold text-sm">Marketplace</div><p class="text-xs text-uni-ink/60 mt-1">Buy & sell textbooks, gadgets & more.</p></div>
                <div class="bg-uni-cream text-uni-ink rounded-2xl p-4 shadow-xl mt-6"><div class="text-2xl mb-1">📚</div><div class="font-extrabold text-sm">Study Groups</div><p class="text-xs text-uni-ink/60 mt-1">Q&A and group study, sorted.</p></div>
            </div>
        </div>
    </main>
    <footer class="text-center text-xs text-white/40 pb-6">UniLife · Made for Kenyan campuses 🇰🇪</footer>
</body>
</html>
