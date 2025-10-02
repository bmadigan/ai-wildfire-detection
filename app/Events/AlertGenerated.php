<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Alert;
use App\Models\Asset;
use App\Models\EventIdx;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * AlertGenerated Event
 *
 * Fired when an alert has been generated for a fire event near a protected asset.
 * Triggers notification sending (email, SMS, etc.) if configured.
 */
class AlertGenerated
{
    use Dispatchable, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Alert $alert,
        public EventIdx $event,
        public Asset $asset
    ) {}
}
