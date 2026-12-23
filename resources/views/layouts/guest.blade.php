<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'HAKKU') }} — Pendamping Hak Konsumen</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans bg-paper text-ink antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center px-4 py-8 bg-paper">
            <div class="mb-6 text-center">
                <a href="/" class="inline-flex items-center gap-3">
                    <span class="w-11 h-11 rounded-hakku bg-deep text-brass2 flex items-center justify-center font-display font-bold text-xl shadow-soft border border-deep3">
                        H
                    </span>
                    <span class="text-left">
                        <span class="block font-display text-2xl font-semibold tracking-tight text-ink leading-none">HAKKU</span>
                        <span class="block text-xs text-ink3 mt-0.5">Pendamping Hak Konsumen</span>
                    </span>
                </a>
            </div>

            <div class="w-full sm:max-w-md px-6 py-6 bg-card border border-line rounded-hakku shadow-soft">
                {{ $slot }}
            </div>

            <p class="mt-6 text-xs text-ink3 text-center max-w-md">
                Prototipe lomba dengan data dummy. Korpus aturan adalah ringkasan internal dan bukan nasihat hukum.
            </p>
        </div>
    </body>
</html>
