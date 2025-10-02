<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Events\NormalizeRawEvent;
use App\Events\CsvFileIngested;
use App\Events\EventsNormalized;
use App\Models\EventRaw;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * NormalizeIngestedEvents Listener (SYNC)
 *
 * Subscribes to: CsvFileIngested
 * Action: Normalize raw events into events_idx table
 * Fires: EventsNormalized
 */
class NormalizeIngestedEvents
{
    /**
     * Create the event listener.
     */
    public function __construct(
        protected NormalizeRawEvent $normalizeRawEvent
    ) {}

    /**
     * Handle the event.
     */
    public function handle(CsvFileIngested $event): void
    {
        Log::info('NormalizeIngestedEvents: Starting normalization', [
            'file_path' => $event->filePath,
            'row_count' => $event->rowCount,
            'run_id' => $event->runId,
        ]);

        // Query for unprocessed events (not in events_idx)
        $query = EventRaw::query()
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('events_idx')
                    ->whereColumn('events_idx.id', 'events_raw.id');
            })
            ->orderBy('id');

        $totalCount = $query->count();

        if ($totalCount === 0) {
            Log::info('NormalizeIngestedEvents: No unprocessed events found');

            return;
        }

        $stats = [
            'processed' => 0,
            'created' => 0,
            'updated' => 0,
            'errors' => 0,
        ];

        // Process in chunks
        $query->chunk(1000, function ($events) use (&$stats) {
            foreach ($events as $rawEvent) {
                try {
                    $eventIdx = $this->normalizeRawEvent->run($rawEvent);

                    if ($eventIdx->wasRecentlyCreated) {
                        $stats['created']++;
                    } else {
                        $stats['updated']++;
                    }

                    $stats['processed']++;
                } catch (\Exception $e) {
                    Log::error('NormalizeIngestedEvents: Failed to normalize event', [
                        'event_id' => $rawEvent->id,
                        'error' => $e->getMessage(),
                    ]);
                    $stats['errors']++;
                }
            }
        });

        Log::info('NormalizeIngestedEvents: Completed', $stats);

        // Fire EventsNormalized event
        EventsNormalized::dispatch($stats['created'] + $stats['updated'], $event->runId);
    }
}
