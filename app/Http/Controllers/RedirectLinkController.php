<?php

namespace App\Http\Controllers;

use App\Models\Link;
use App\Models\Stat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class RedirectLinkController extends Controller
{
    /**
     * Redirect a short code to its long URL and record the click.
     */
    public function __invoke(Link $link): RedirectResponse
    {
        abort_unless($link->isAvailable(), Response::HTTP_GONE);

        Stat::query()->whereKey($link->code)->increment('clicks', 1, ['last_click_at' => now()]);

        return redirect()
            ->away($link->long_url, Response::HTTP_FOUND)
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }
}
