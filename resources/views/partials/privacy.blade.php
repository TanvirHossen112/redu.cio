<section aria-labelledby="privacy-title" class="mx-auto mt-20 max-w-4xl">
    <h2 id="privacy-title" class="text-center font-display text-xl font-semibold tracking-wide text-mist-300">Private by design</h2>

    <ul class="mt-8 grid gap-x-8 gap-y-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($promises as $promise)
            <li class="flex gap-3">
                <svg class="mt-0.5 size-5 shrink-0 text-gold-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $promise['icon'] }}" />
                </svg>
                <div>
                    <h3 class="font-medium">{{ $promise['title'] }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-mist-500">{{ $promise['text'] }}</p>
                </div>
            </li>
        @endforeach
    </ul>
</section>
