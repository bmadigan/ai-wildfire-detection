<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Vectors\EmbedText;
use App\Models\EventIdx;
use App\Models\Run;
use App\Services\SqliteVecService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DataIndexCommand extends Command
{
    protected $signature = 'data:index
                            {--batch=25 : Batch size for processing (default 25 to avoid rate limits)}
                            {--from-id= : Start from specific indexed event ID}
                            {--delay=200 : Delay in milliseconds between requests (default 200ms)}';

    protected $description = 'Generate vector embeddings for indexed fire detection events';

    public function handle(EmbedText $embedText, SqliteVecService $vecService): int
    {
        $batchSize = (int) $this->option('batch');
        $fromId = $this->option('from-id') !== null ? (int) $this->option('from-id') : null;
        $delayMs = (int) $this->option('delay');

        $run = Run::create([
            'command' => 'data:index',
            'params_json' => ['batch_size' => $batchSize, 'from_id' => $fromId],
            'row_counts_json' => [
                'processed' => 0,
                'created' => 0,
                'errors' => 0,
            ],
            'started_at' => Carbon::now(),
        ]);

        $this->info('Finding un-vectorized events...');

        $query = EventIdx::query()
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('vectors')
                    ->whereColumn('vectors.source_event_id', 'events_idx.id');
            })
            ->orderBy('id');

        if ($fromId !== null) {
            $query->where('id', '>=', $fromId);
        }

        $totalCount = $query->count();

        if ($totalCount === 0) {
            $this->info('No un-vectorized events found');
            $run->update([
                'finished_at' => Carbon::now(),
                'row_counts_json' => [
                    'processed' => 0,
                    'created' => 0,
                    'errors' => 0,
                ],
            ]);

            return self::SUCCESS;
        }

        $this->info("Found {$totalCount} event(s) to vectorize");
        $progressBar = $this->output->createProgressBar($totalCount);
        $progressBar->start();

        $stats = ['processed' => 0, 'created' => 0, 'errors' => 0];

        $query->chunk($batchSize, function ($events) use ($embedText, $vecService, &$stats, $progressBar, $delayMs) {
            foreach ($events as $event) {
                $retryCount = 0;
                $maxRetries = 3;
                $success = false;

                while (! $success && $retryCount < $maxRetries) {
                    try {
                        $embedding = $embedText->run($event->text_explainer);

                        $vecService->storeVector(
                            $event->id,
                            $event->text_explainer,
                            $embedding,
                            [
                                'quality_bucket' => $event->quality_bucket,
                                'geohash5' => $event->geohash5,
                            ]
                        );

                        $stats['created']++;
                        $stats['processed']++;
                        $success = true;

                        // Rate limiting: delay between successful requests
                        usleep($delayMs * 1000);
                    } catch (\Exception $e) {
                        // Check if it's a rate limiting error
                        if (str_contains($e->getMessage(), '429') || str_contains($e->getMessage(), 'ThrottlingException')) {
                            $retryCount++;
                            $waitTime = min(pow(2, $retryCount), 8); // Exponential backoff: 2s, 4s, 8s

                            if ($retryCount < $maxRetries) {
                                $this->warn("\nRate limited on event {$event->id}, waiting {$waitTime}s before retry {$retryCount}/{$maxRetries}...");
                                sleep($waitTime);
                            } else {
                                $this->error("\nFailed to vectorize event {$event->id} after {$maxRetries} retries: Rate limited");
                                $stats['errors']++;
                            }
                        } else {
                            // Non-rate-limit error, don't retry
                            $this->error("\nFailed to vectorize event {$event->id}: ".$e->getMessage());
                            $stats['errors']++;
                            break;
                        }
                    }
                }

                $progressBar->advance();
            }
        });

        $progressBar->finish();
        $this->newLine(2);

        $run->update([
            'finished_at' => Carbon::now(),
            'row_counts_json' => [
                'processed' => $stats['processed'],
                'created' => $stats['created'],
                'errors' => $stats['errors'],
            ],
            'error_json' => $stats['errors'] > 0 ? [
                'error_count' => $stats['errors'],
                'message' => 'Some events failed to vectorize',
            ] : null,
        ]);

        $this->info('=== Summary ===');
        $this->table(['Metric', 'Value'], [
            ['Events Processed', $stats['processed']],
            ['Vectors Created', $stats['created']],
            ['Errors', $stats['errors']],
        ]);

        return $stats['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
