@props(['title', 'heading', 'message'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">

        <title>{{ $title }} · {{ config('app.name', 'reducio') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts'])
    </head>
    <body class="flex min-h-screen flex-col font-sans text-mist-100 antialiased">
        <canvas id="particles" class="pointer-events-none fixed inset-0 -z-10 size-full" aria-hidden="true"></canvas>

        <header class="mx-auto flex w-full max-w-5xl items-center px-6 py-6">
            <a href="{{ route('home') }}" class="font-display text-2xl font-semibold tracking-wide text-gold-400">
                reduc.io
            </a>
        </header>

        <main class="mx-auto flex w-full max-w-2xl flex-1 flex-col items-center px-6 pt-12 pb-16 text-center sm:pt-20">
            <h1 class="font-display text-3xl font-semibold tracking-wide sm:text-5xl">{{ $heading }}</h1>
            <p class="mt-4 text-lg text-mist-300">{{ $message }}</p>

            <a href="{{ route('home') }}" class="mt-10 rounded-md bg-gold-400 px-6 py-3 font-semibold text-night-950 transition hover:bg-gold-500">
                Shrink a new link
            </a>
        </main>
    </body>
</html>
