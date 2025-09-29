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
                            {--batch=100 : Batch size for processing}
                            {--from-id= : Start from specific indexed event ID}';

    protected $description = 'Generate vector embeddings for indexed fire detection events';

    public function handle(EmbedText $embedText, SqliteVecService $vecService): int
    {
        $batchSize = (int) $this->option('batch');
        $fromId = $this->option('from-id') !== null ? (int) $this->option('from-id') : null;

        $run = Run::create([
            'command' => 'data:index',
            'params_json' => ['batch_size' => $batchSize, 'from_id' => $fromId],
            'status' => 'running',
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
            $run->update(['status' => 'completed', 'completed_at' => Carbon::now(), 'rows_processed' => 0]);

            return self::SUCCESS;
        }

        $this->info("Found {$totalCount} event(s) to vectorize");
        $progressBar = $this->output->createProgressBar($totalCount);
        $progressBar->start();

        $stats = ['processed' => 0, 'created' => 0, 'errors' => 0];

        $query->chunk($batchSize, function ($events) use ($embedText, $vecService, &$stats, $progressBar) {
            foreach ($events as $event) {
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
                } catch (\Exception $e) {
                    $this->error("\nFailed to vectorize event {$event->id}: ".$e->getMessage());
                    $stats['errors']++;
                }

                $progressBar->advance();
            }
        });

        $progressBar->finish();
        $this->newLine(2);

        $run->update([
            'status' => $stats['errors'] > 0 ? 'failed' : 'completed',
            'completed_at' => Carbon::now(),
            'rows_processed' => $stats['processed'],
            'rows_inserted' => $stats['created'],
            'errors' => $stats['errors'],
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
