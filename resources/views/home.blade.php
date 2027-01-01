<x-layouts.app :page="$page" :pages="$pages">
    <div x-show="$store.router.is('home')" @if ($page !=='home' ) x-cloak @endif>
        <section class="mx-auto max-w-2xl pt-12 text-center sm:pt-20">
            <h1 class="font-display text-3xl font-semibold tracking-wide sm:text-5xl">
                Shrink any link
            </h1>
            <p class="mt-4 text-lg text-mist-300">
                Paste a long URL and get a short one back.
            </p>
        </section>

        <section x-data="shortener(@js(route('api.v1.links.store')), @js(array_values($expiryOptions)[0]), @js(config('app.timezone')))" @link-deleted.window="forgetDeleted($event.detail.code)" class="mx-auto mt-10 max-w-2xl rounded-xl bg-night-900 p-5 shadow-2xl shadow-black/40 sm:p-6">
            <form x-show="!result" @submit.prevent="submit()" novalidate>
                <label for="url" class="sr-only">Long URL</label>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <div class="relative flex-1">
                        <input id="url" type="url" x-model="url" required autofocus placeholder="https://example.com/a-very-long-link" class="w-full rounded-md bg-night-800 py-3 pr-20 pl-4 text-lg placeholder:text-mist-500 focus:ring-2 focus:ring-gold-400/60 focus:outline-none" :aria-invalid="firstError('url') !== ''">
                        <button type="button" x-show="canPaste" @click="paste()" class="absolute top-1/2 right-2 -translate-y-1/2 rounded px-3 py-1.5 text-sm text-mist-300 transition hover:bg-night-700 hover:text-mist-100">
                            Paste
                        </button>
                    </div>
                    <button type="submit" :disabled="isSubmitting" class="rounded-md bg-gold-400 px-8 py-3 text-lg font-semibold text-night-950 transition hover:bg-gold-500 disabled:opacity-60">
                        <span x-text="isSubmitting ? 'Shrinking…' : 'Shrink'"></span>
                    </button>
                </div>
                <p x-show="firstError('url')" x-text="firstError('url')" class="mt-2 text-danger-400" role="alert"></p>

                <button type="button" @click="showOptions = !showOptions" :aria-expanded="showOptions" aria-controls="link-options" class="mt-4 flex items-center gap-2 text-sm text-mist-300 transition hover:text-mist-100">
                    <span class="inline-block transition-transform" :class="showOptions && 'rotate-90'" aria-hidden="true">›</span>
                    More options
                </button>

                <div id="link-options" x-show="showOptions" x-transition x-cloak class="mt-4 grid grid-cols-1 items-start gap-y-4 transition-[grid-template-columns] duration-300 ease-out sm:gap-y-0" :class="expiryChoice === 'custom' ? 'sm:grid-cols-[1fr_1fr_1fr]' : 'sm:grid-cols-[1fr_1fr_0fr]'">
                    <label class="block min-w-0 sm:pr-2">
                        <span class="text-sm text-mist-300">Custom alias</span>
                        <input type="text" x-model="alias" maxlength="32" placeholder="my-link" class="mt-1 w-full rounded-md bg-night-800 px-3 py-2.5 placeholder:text-mist-500 focus:ring-2 focus:ring-gold-400/60 focus:outline-none">
                        <span class="mt-1 block text-sm text-mist-500">3–32 letters, numbers, - or _</span>
                        <span x-show="firstError('alias')" x-text="firstError('alias')" class="mt-1 block text-danger-400" role="alert"></span>
                    </label>

                    <div class="min-w-0 sm:pl-2">
                        <label for="expiry" class="text-sm text-mist-300">Expires after</label>
                        <select id="expiry" x-model="expiryChoice" class="mt-1 w-full rounded-md bg-night-800 px-3 py-2.5 focus:ring-2 focus:ring-gold-400/60 focus:outline-none">
                            @foreach ($expiryOptions as $label => $date)
                                <option value="{{ $date }}">{{ $label }}</option>
                            @endforeach
                            <option value="custom">Custom date…</option>
                        </select>
                        <span x-show="firstError('expires_at')" x-text="firstError('expires_at')" class="mt-1 block text-danger-400" role="alert"></span>
                    </div>

                    <div class="min-w-0 overflow-hidden transition-opacity duration-300" :class="expiryChoice === 'custom' ? 'opacity-100' : 'opacity-0 max-sm:hidden'" :inert="expiryChoice !== 'custom'">
                        <label class="block min-w-40 sm:pl-4">
                            <span class="text-sm text-mist-300">Expiry date</span>
                            <input type="date" x-model="customExpiryDate" min="{{ $earliestExpiryDate }}" max="{{ $latestExpiryDate }}" class="mt-1 w-full rounded-md bg-night-800 px-3 py-2.5 focus:ring-2 focus:ring-gold-400/60 focus:outline-none">
                        </label>
                    </div>
                </div>

                <p x-show="message && Object.keys(errors).length === 0" x-text="message" class="mt-4 text-danger-400" role="alert"></p>
            </form>

            <div x-cloak x-show="result" x-transition.opacity.duration.300ms class="space-y-5">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                    <div class="min-w-0 flex-1 space-y-4">
                        <p class="text-sm text-mist-300">Your short link</p>

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <a :href="result?.short_url" x-text="result?.short_url" target="_blank" rel="noopener" class="flex-1 text-xl font-medium break-all text-gold-400 hover:underline sm:text-2xl"></a>
                            <button type="button" @click="copy('url')" class="rounded-md bg-night-800 px-5 py-2 text-sm font-medium transition hover:bg-night-700">
                                <span x-text="copied === 'url' ? 'Copied' : 'Copy'"></span>
                            </button>
                        </div>

                        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                            <dt class="text-mist-500">Goes to</dt>
                            <dd x-text="result?.long_url" class="break-all text-mist-300"></dd>
                            <dt class="text-mist-500">Expires</dt>
                            <dd x-text="result ? formatDate(result.expires_at) : ''" class="text-mist-300"></dd>
                        </dl>
                    </div>

                    <figure class="mx-auto shrink-0 sm:mx-0">
                        <div x-html="qrCode()" role="img" :aria-label="'QR code for ' + (result?.short_url ?? '')" class="size-32 overflow-hidden rounded-lg [&>svg]:size-full"></div>
                        <figcaption class="mt-1 text-center text-xs text-mist-500">Scan to open</figcaption>
                    </figure>
                </div>

                <div class="rounded-lg bg-night-800 p-4">
                    <p class="text-sm font-medium">Delete token</p>
                    <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-center">
                        <code x-text="result?.delete_token" class="flex-1 font-mono text-sm break-all text-mist-300"></code>
                        <button type="button" @click="copy('token')" class="rounded-md bg-night-700 px-5 py-2 text-sm font-medium transition hover:bg-night-950">
                            <span x-text="copied === 'token' ? 'Copied' : 'Copy'"></span>
                        </button>
                    </div>
                    <p class="mt-2 text-sm text-mist-500">Save it now. It is shown only once and is needed to delete this link.</p>
                </div>

                <button type="button" @click="reset()" class="w-full rounded-md px-6 py-3 text-mist-300 transition hover:bg-night-800 hover:text-mist-100">
                    Shrink another link
                </button>
            </div>
        </section>

        @include('partials.privacy')
    </div>

    <div x-show="$store.router.is('about')" @if ($page !=='about' ) x-cloak @endif>
        @include('partials.about')
    </div>
</x-layouts.app>