<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * CsvFileIngested Event
 *
 * Fired when a NASA FIRMS CSV file has been successfully ingested into the events_raw table.
 * Triggers normalization of raw events into the events_idx table.
 */
class CsvFileIngested
{
    use Dispatchable, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public string $filePath,
        public int $rowCount,
        public int $runId
    ) {}
}
