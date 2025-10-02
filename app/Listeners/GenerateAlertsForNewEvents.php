<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Alerts\GenerateAlert;
use App\Actions\Assets\ComputeNearestAssets;
use App\Actions\Events\SelectNewQualifyingEvents;
use App\Events\AlertGenerated;
use App\Events\VectorsGenerated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * GenerateAlertsForNewEvents Listener (QUEUED)
 *
 * Subscribes to: VectorsGenerated
 * Action: Select qualifying events, compute nearest assets, generate alerts
 * Fires: AlertGenerated (for each alert created)
 */
class GenerateAlertsForNewEvents implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct(
        protected SelectNewQualifyingEvents $selectEvents,
        protected ComputeNearestAssets $computeAssets,
        protected GenerateAlert $generateAlert
    ) {}

    /**
     * Handle the event.
     */
    public function handle(VectorsGenerated $event): void
    {
        Log::info('GenerateAlertsForNewEvents: Starting alert generation', [
            'vectors_created' => $event->vectorsCreated,
            'run_id' => $event->runId,
        ]);

        // Build thresholds from config
        $thresholds = [
            'confidence' => config('wildfire.thresholds.confidence_min'),
            'frp' => config('wildfire.thresholds.frp_min'),
            'daynight' => config('wildfire.thresholds.day_night'),
        ];

        // Select qualifying events (new events only, no watermark needed since we're event-driven)
        $events = $this->selectEvents->run($thresholds, null);

        if ($events->isEmpty()) {
            Log::info('GenerateAlertsForNewEvents: No qualifying events found');

            return;
        }

        $stats = [
            'events_processed' => 0,
            'alerts_generated' => 0,
            'errors' => 0,
        ];

        // Process each qualifying event
        foreach ($events as $eventIdx) {
            $stats['events_processed']++;

            try {
                // Find nearest assets
                $nearestAssets = $this->computeAssets->run($eventIdx);

                if ($nearestAssets->isEmpty()) {
                    continue;
                }

                // Generate alert for each nearby asset
                foreach ($nearestAssets as $item) {
                    $asset = $item['asset'];
                    $distanceKm = $item['distance_km'];

                    try {
                        $alert = $this->generateAlert->run($eventIdx, $asset);

                        if ($alert) {
                            $stats['alerts_generated']++;

                            // Fire AlertGenerated event
                            AlertGenerated::dispatch($alert, $eventIdx, $asset);

                            Log::info('GenerateAlertsForNewEvents: Alert generated', [
                                'alert_id' => $alert->id,
                                'event_id' => $eventIdx->id,
                                'asset_id' => $asset->id,
                                'severity' => $alert->severity,
                                'distance_km' => $distanceKm,
                            ]);
                        }
                    } catch (\Exception $e) {
                        Log::error('GenerateAlertsForNewEvents: Failed to generate alert', [
                            'event_id' => $eventIdx->id,
                            'asset_id' => $asset->id,
                            'error' => $e->getMessage(),
                        ]);
                        $stats['errors']++;
                    }
                }
            } catch (\Exception $e) {
                Log::error('GenerateAlertsForNewEvents: Failed to process event', [
                    'event_id' => $eventIdx->id,
                    'error' => $e->getMessage(),
                ]);
                $stats['errors']++;
            }
        }

        Log::info('GenerateAlertsForNewEvents: Completed', $stats);
    }
}
