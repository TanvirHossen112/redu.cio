<x-layouts.app title="About me">
    <article class="mx-auto mt-12 max-w-2xl rounded-xl bg-night-900 p-6 shadow-2xl shadow-black/40 sm:mt-20 sm:p-10">
        <h1 class="font-display text-3xl font-semibold tracking-wide">About me</h1>

        <div class="mt-6 space-y-4 text-lg leading-relaxed text-mist-300">
            <p>
                Hello, I'm the maker of <span class="font-display font-semibold text-gold-400">reducio</span>,
                a small tool that turns long links into short ones.
            </p>
            <p>Replace this text with a few lines about yourself.</p>
        </div>

        <a href="{{ route('home') }}" class="mt-8 inline-block rounded-md bg-gold-400 px-6 py-3 font-semibold text-night-950 transition hover:bg-gold-500">
            Back to home
        </a>
    </article>
</x-layouts.app>
