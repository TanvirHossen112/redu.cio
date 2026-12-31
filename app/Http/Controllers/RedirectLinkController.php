<?php

namespace App\Http\Controllers;

use App\Jobs\RecordLinkClick;
use App\Models\Link;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class RedirectLinkController extends Controller
{
    /**
     * Redirect a short code to its long URL and queue the click count.
     */
    public function __invoke(Link $link): RedirectResponse
    {
        abort_unless($link->isAvailable(), Response::HTTP_GONE);

        RecordLinkClick::dispatch($link->code, now());

        return redirect()
            ->away($link->long_url, Response::HTTP_FOUND)
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }
}
