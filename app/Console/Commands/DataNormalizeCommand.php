<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Events\NormalizeRawEvent;
use App\Models\EventRaw;
use App\Models\Run;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DataNormalizeCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:normalize
                            {--batch=1000 : Batch size for processing}
                            {--from-id= : Start from specific raw event ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Normalize raw fire detection events into indexed events';

    /**
     * Execute the console command.
     */
    public function handle(NormalizeRawEvent $normalizeRawEvent): int
    {
        $batchSize = (int) $this->option('batch');
        $fromId = $this->option('from-id') !== null ? (int) $this->option('from-id') : null;

        // Create run record
        $run = Run::create([
            'command' => 'data:normalize',
            'params_json' => [
                'batch_size' => $batchSize,
                'from_id' => $fromId,
            ],
            'status' => 'running',
            'started_at' => Carbon::now(),
        ]);

        $this->info('Finding unprocessed events...');

        // Query for unprocessed events (not in events_idx)
        $query = EventRaw::query()
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('events_idx')
                    ->whereColumn('events_idx.id', 'events_raw.id');
            })
            ->orderBy('id');

        if ($fromId !== null) {
            $query->where('id', '>=', $fromId);
        }

        $totalCount = $query->count();

        if ($totalCount === 0) {
            $this->info('No unprocessed events found');
            $run->update([
                'status' => 'completed',
                'completed_at' => Carbon::now(),
                'rows_processed' => 0,
            ]);

            return self::SUCCESS;
        }

        $this->info("Found {$totalCount} event(s) to normalize");

        $progressBar = $this->output->createProgressBar($totalCount);
        $progressBar->start();

        $stats = [
            'processed' => 0,
            'created' => 0,
            'updated' => 0,
            'errors' => 0,
        ];

        // Process in chunks
        $query->chunk($batchSize, function ($events) use ($normalizeRawEvent, &$stats, $progressBar) {
            foreach ($events as $event) {
                try {
                    $eventIdx = $normalizeRawEvent->run($event);

                    if ($eventIdx->wasRecentlyCreated) {
                        $stats['created']++;
                    } else {
                        $stats['updated']++;
                    }

                    $stats['processed']++;
                } catch (\Exception $e) {
                    $this->error("\nFailed to normalize event {$event->id}: ".$e->getMessage());
                    $stats['errors']++;
                }

                $progressBar->advance();
            }
        });

        $progressBar->finish();
        $this->newLine(2);

        // Update run record
        $run->update([
            'status' => $stats['errors'] > 0 ? 'failed' : 'completed',
            'completed_at' => Carbon::now(),
            'rows_processed' => $stats['processed'],
            'rows_inserted' => $stats['created'],
            'rows_updated' => $stats['updated'],
            'errors' => $stats['errors'],
        ]);

        // Display summary
        $this->info('=== Summary ===');
        $this->table(
            ['Metric', 'Value'],
            [
                ['Events Processed', $stats['processed']],
                ['Events Created', $stats['created']],
                ['Events Updated', $stats['updated']],
                ['Errors', $stats['errors']],
            ]
        );

        return $stats['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
