<?php

namespace App\Jobs;

use App\Models\Stat;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecordLinkClick implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $code,
        public CarbonInterface $clickedAt,
    ) {}

    /**
     * Count the click against the link's stats.
     */
    public function handle(): void
    {
        Stat::query()
            ->whereKey($this->code)
            ->increment('clicks', 1, ['last_click_at' => $this->clickedAt]);
    }
}
