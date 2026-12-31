<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    /**
     * Show the single-page app starting on the home section.
     */
    public function home(): View
    {
        return $this->render('home');
    }

    /**
     * Show the single-page app starting on the about section.
     */
    public function about(): View
    {
        return $this->render('about');
    }

    /**
     * Render the single-page view; the client switches sections without a reload.
     */
    private function render(string $page): View
    {
        $latestExpiry = now()->addDays((int) config('shortener.max_ttl_days'));

        return view('home', [
            'page' => $page,
            'pages' => $this->pages(),
            'expiryOptions' => $this->expiryOptions($latestExpiry),
            'earliestExpiryDate' => now()->addDay()->toDateString(),
            'latestExpiryDate' => $latestExpiry->toDateString(),
            'promises' => $this->privacyPromises(),
        ]);
    }

    /**
     * Client-side pages with their URL path and document title.
     *
     * @return array<string, array{path: string, title: string}>
     */
    private function pages(): array
    {
        $appName = config('app.name', 'reducio');

        return [
            'home' => ['path' => route('home', absolute: false), 'title' => $appName],
            'about' => ['path' => route('about', absolute: false), 'title' => 'About me · '.$appName],
        ];
    }

    /**
     * Preset expiry choices as label => Y-m-d date, limited to the maximum lifetime.
     *
     * @return array<string, string>
     */
    private function expiryOptions(\DateTimeInterface $latestExpiry): array
    {
        return collect([
            '1 month' => now()->addMonthNoOverflow(),
            '3 months' => now()->addMonthsNoOverflow(3),
            '6 months' => now()->addMonthsNoOverflow(6),
            '1 year' => now()->addYearNoOverflow(),
            '3 years' => now()->addYearsNoOverflow(3),
        ])
            ->filter(fn (\DateTimeInterface $date): bool => $date <= $latestExpiry)
            ->map(fn (\DateTimeInterface $date): string => $date->format('Y-m-d'))
            ->all();
    }

    /**
     * Privacy promises shown below the form, each with a Heroicons outline path.
     *
     * @return list<array{title: string, text: string, icon: string}>
     */
    private function privacyPromises(): array
    {
        return [
            [
                'title' => 'No account needed',
                'text' => 'Shorten and delete links without signing up or giving an email.',
                'icon' => 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.1a7.5 7.5 0 0 1 15 0M3 3l18 18',
            ],
            [
                'title' => 'No tracking',
                'text' => 'No analytics, ads or third-party scripts. Opening a short link sets no cookies.',
                'icon' => 'M3.98 8.22A10.48 10.48 0 0 0 1.93 12C3.23 16.34 7.24 19.5 12 19.5c.99 0 1.95-.14 2.86-.4M6.23 6.23A10.45 10.45 0 0 1 12 4.5c4.76 0 8.77 3.16 10.07 7.5a10.52 10.52 0 0 1-4.29 5.77M6.23 6.23 3 3m3.23 3.23 3.65 3.65m7.89 7.89L21 21m-3.23-3.23-3.65-3.65m0 0a3 3 0 1 0-4.24-4.24m4.24 4.24L9.88 9.88',
            ],
            [
                'title' => 'Minimal data',
                'text' => 'Only the URL, its expiry date and a total click count are kept. No IP addresses or device details.',
                'icon' => 'M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375',
            ],
            [
                'title' => 'Hard-to-guess links',
                'text' => 'Codes are scrambled, not numbered in order, so links cannot be found by counting.',
                'icon' => 'M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z',
            ],
            [
                'title' => 'Only you can delete',
                'text' => 'Your delete token is stored hashed. Without it, nobody can remove your link.',
                'icon' => 'M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.03 5.91c-.57-.1-1.17.03-1.58.44L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.82c0-.6.24-1.17.66-1.59l6.4-6.4c.41-.41.54-1.01.44-1.58A6 6 0 1 1 21.75 8.25Z',
            ],
            [
                'title' => 'Links expire',
                'text' => 'Every link stops working on the date you choose.',
                'icon' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
            ],
        ];
    }
}
