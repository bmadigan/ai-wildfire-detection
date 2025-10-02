<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * VectorsGenerated Event
 *
 * Fired when vector embeddings have been generated for fire events.
 * Triggers alert generation for events near protected assets.
 */
class VectorsGenerated
{
    use Dispatchable, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public int $vectorsCreated,
        public int $runId
    ) {}
}
