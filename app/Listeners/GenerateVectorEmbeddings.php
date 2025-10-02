<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Vectors\EmbedText;
use App\Events\EventsNormalized;
use App\Events\VectorsGenerated;
use App\Models\EventIdx;
use App\Models\Vector;
use App\Services\AiAuditLogger;
use App\Services\SqliteVecService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * GenerateVectorEmbeddings Listener (QUEUED)
 *
 * Subscribes to: EventsNormalized
 * Action: Generate vector embeddings for un-vectorized events
 * Fires: VectorsGenerated
 * AI Audit: Logs every embedding generation
 */
class GenerateVectorEmbeddings implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct(
        protected EmbedText $embedText,
        protected SqliteVecService $vecService,
        protected AiAuditLogger $auditLogger
    ) {}

    /**
     * Handle the event.
     */
    public function handle(EventsNormalized $event): void
    {
        Log::info('GenerateVectorEmbeddings: Starting vector generation', [
            'events_normalized' => $event->eventsNormalized,
            'run_id' => $event->runId,
        ]);

        // Query for un-vectorized events
        $query = EventIdx::query()
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('vectors')
                    ->whereColumn('vectors.source_event_id', 'events_idx.id');
            })
            ->orderBy('id');

        $totalCount = $query->count();

        if ($totalCount === 0) {
            Log::info('GenerateVectorEmbeddings: No un-vectorized events found');

            return;
        }

        $stats = ['processed' => 0, 'created' => 0, 'errors' => 0];

        // Process in smaller chunks with rate limiting
        $query->chunk(25, function ($events) use (&$stats) {
            foreach ($events as $eventIdx) {
                $retryCount = 0;
                $maxRetries = 3;
                $success = false;

                while (! $success && $retryCount < $maxRetries) {
                    try {
                        $startTime = now();
                        $embedding = $this->embedText->run($eventIdx->text_explainer);
                        $latencyMs = (int) $startTime->diffInMilliseconds(now());

                        $this->vecService->storeVector(
                            $eventIdx->id,
                            $eventIdx->text_explainer,
                            $embedding,
                            [
                                'quality_bucket' => $eventIdx->quality_bucket,
                                'geohash5' => $eventIdx->geohash5,
                            ]
                        );

                        $stats['created']++;
                        $stats['processed']++;
                        $success = true;

                        // Rate limiting: 200ms delay between successful requests
                        usleep(200000);
                    } catch (\Exception $e) {
                        // Check if it's a rate limiting error
                        if (str_contains($e->getMessage(), '429') || str_contains($e->getMessage(), 'ThrottlingException')) {
                            $retryCount++;
                            $waitTime = min(pow(2, $retryCount), 8); // Exponential backoff: 2s, 4s, 8s

                            if ($retryCount < $maxRetries) {
                                Log::warning('GenerateVectorEmbeddings: Rate limited, waiting '.$waitTime.'s before retry', [
                                    'event_id' => $eventIdx->id,
                                    'retry' => $retryCount,
                                    'max_retries' => $maxRetries,
                                ]);
                                sleep($waitTime);
                            } else {
                                Log::error('GenerateVectorEmbeddings: Failed after max retries', [
                                    'event_id' => $eventIdx->id,
                                    'error' => 'Rate limited',
                                ]);
                                $stats['errors']++;
                            }
                        } else {
                            // Non-rate-limit error, don't retry
                            Log::error('GenerateVectorEmbeddings: Failed to vectorize event', [
                                'event_id' => $eventIdx->id,
                                'error' => $e->getMessage(),
                            ]);
                            $stats['errors']++;
                            break;
                        }
                    }
                }
            }
        });

        Log::info('GenerateVectorEmbeddings: Completed', $stats);

        // Fire VectorsGenerated event
        VectorsGenerated::dispatch($stats['created'], $event->runId);
    }
}
