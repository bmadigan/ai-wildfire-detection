<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * EventsNormalized Event
 *
 * Fired when raw events have been normalized into the events_idx table.
 * Triggers vector embedding generation for the normalized events.
 */
class EventsNormalized
{
    use Dispatchable, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public int $eventsNormalized,
        public int $runId
    ) {}
}
