<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — UniLife</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-uni-cream text-uni-ink min-h-screen">
    <header class="bg-uni-teal text-white">
        <div class="max-w-3xl mx-auto flex items-center gap-2.5 px-5 py-4">
            <span class="w-9 h-9 rounded-xl bg-uni-gold flex items-center justify-center">
                <svg class="w-5 h-5 text-uni-tealdeep" fill="currentColor" viewBox="0 0 24 24"><path d="M12 3 1 9l11 6 9-4.91V17h2V9L12 3z"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg>
            </span>
            <span class="text-lg font-extrabold">Uni<span class="text-uni-gold">Life</span></span>
            <a href="{{ url('/') }}" class="ml-auto text-sm font-semibold text-white/70 hover:text-uni-gold">← Back to UniLife</a>
        </div>
    </header>
    <main class="max-w-3xl mx-auto px-5 py-10 prose-sm">
        <h1 class="text-2xl font-extrabold mb-1">{{ $title }}</h1>
        <p class="text-xs text-uni-ink/50 mb-8">Last updated: {{ now()->format('j F Y') }}</p>
        {{ $slot }}
    </main>
</body>
</html>
