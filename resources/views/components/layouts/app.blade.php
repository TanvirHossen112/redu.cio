<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Reducio turns long links into short ones.">

        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'reducio') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts'])
    </head>
    <body class="flex min-h-screen flex-col font-sans text-mist-100 antialiased" x-data="vanishLink(@js(url('/api/v1/links/__CODE__')))" @keydown.escape.window="close()">
        <canvas id="particles" class="pointer-events-none fixed inset-0 -z-10 size-full" aria-hidden="true"></canvas>

        <header class="mx-auto flex w-full max-w-5xl items-center justify-between px-6 py-6">
            <a href="{{ route('home') }}" class="font-display text-2xl font-semibold tracking-wide text-gold-400">
                reducio
            </a>

            <nav class="flex items-center gap-1 text-sm">
                <a href="{{ route('about') }}" @class([
                    'rounded-md px-3 py-2 transition hover:text-mist-100',
                    'text-mist-100' => request()->routeIs('about'),
                    'text-mist-300' => ! request()->routeIs('about'),
                ])>
                    About me
                </a>
                <button type="button" @click="open()" class="rounded-md px-3 py-2 text-mist-300 transition hover:text-mist-100">
                    Delete URL
                </button>
            </nav>
        </header>

        <main class="mx-auto w-full max-w-5xl flex-1 px-6 pb-16">
            {{ $slot }}
        </main>

        <footer class="pb-8 text-center text-sm text-mist-500">
            Links expire when their time is up.
        </footer>

        <div x-cloak x-show="isOpen" x-transition.opacity class="fixed inset-0 z-20 flex items-center justify-center bg-night-950/80 px-4 backdrop-blur-sm" @click.self="close()">
            <section x-show="isOpen" x-transition role="dialog" aria-modal="true" aria-labelledby="delete-title" class="w-full max-w-md rounded-xl bg-night-900 p-6 shadow-2xl shadow-black/50 sm:p-8">
                <h2 id="delete-title" class="font-display text-xl font-semibold">Delete a link</h2>
                <p class="mt-1 text-mist-300">Enter the short link and the delete token you got when you created it.</p>

                <template x-if="isDone">
                    <div class="mt-6 space-y-4">
                        <p>The link is deleted and no longer redirects.</p>
                        <button type="button" @click="close()" class="w-full rounded-md bg-gold-400 px-6 py-3 font-semibold text-night-950 transition hover:bg-gold-500">Close</button>
                    </div>
                </template>

                <form x-show="!isDone" @submit.prevent="submit()" class="mt-6 space-y-4">
                    <label class="block">
                        <span class="text-sm text-mist-300">Short link or code</span>
                        <input type="text" x-model="link" required x-ref="deleteInput" x-effect="isOpen && $nextTick(() => $refs.deleteInput.focus())" placeholder="{{ url('/') }}/aB3dE5f" class="mt-1 w-full rounded-md bg-night-800 px-3 py-2.5 placeholder:text-mist-500 focus:ring-2 focus:ring-gold-400/60 focus:outline-none">
                    </label>
                    <label class="block">
                        <span class="text-sm text-mist-300">Delete token</span>
                        <input type="password" x-model="token" required autocomplete="off" class="mt-1 w-full rounded-md bg-night-800 px-3 py-2.5 focus:ring-2 focus:ring-gold-400/60 focus:outline-none">
                    </label>

                    <p x-show="message" x-text="message" class="text-danger-400" role="alert"></p>

                    <div class="flex gap-3 pt-2">
                        <button type="button" @click="close()" class="flex-1 rounded-md px-6 py-3 text-mist-300 transition hover:bg-night-800 hover:text-mist-100">Cancel</button>
                        <button type="submit" :disabled="isSubmitting" class="flex-1 rounded-md bg-gold-400 px-6 py-3 font-semibold text-night-950 transition hover:bg-gold-500 disabled:opacity-60">
                            <span x-text="isSubmitting ? 'Deleting…' : 'Delete'"></span>
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </body>
</html>
