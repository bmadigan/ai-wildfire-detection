<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Events\IngestLocalCsv;
use App\Models\Run;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class DataPullCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:pull
                            {--dir= : Directory containing CSV files}
                            {--pattern=*.csv : File pattern to match}
                            {--max-rows=50000 : Batch size}
                            {--dry-run : Validate only, do not persist}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ingest NASA FIRMS CSV files into events_raw table';

    /**
     * Execute the console command.
     */
    public function handle(IngestLocalCsv $ingestLocalCsv): int
    {
        $directory = $this->option('dir');
        $pattern = $this->option('pattern');
        $maxRows = (int) $this->option('max-rows');
        $dryRun = $this->option('dry-run');

        if ($directory === null) {
            $this->error('Please specify --dir option');

            return self::FAILURE;
        }

        if (! is_dir($directory)) {
            $this->error("Directory not found: {$directory}");

            return self::FAILURE;
        }

        // Find matching CSV files
        $files = File::glob(rtrim($directory, '/').'/'.$pattern);

        if (count($files) === 0) {
            $this->warn("No files matching pattern '{$pattern}' found in {$directory}");

            return self::SUCCESS;
        }

        $this->info('Found '.count($files).' file(s) to process');

        // Create run record
        $run = null;
        if (! $dryRun) {
            $run = Run::create([
                'command' => 'data:pull',
                'params_json' => [
                    'directory' => $directory,
                    'pattern' => $pattern,
                    'max_rows' => $maxRows,
                    'files' => array_map('basename', $files),
                ],
                'status' => 'running',
                'started_at' => Carbon::now(),
            ]);
        }

        $totalStats = [
            'rows_read' => 0,
            'rows_written' => 0,
            'rows_skipped' => 0,
            'rejects' => [],
            'errors' => 0,
        ];

        // Process each file
        foreach ($files as $file) {
            $this->info('Processing: '.basename($file));

            try {
                $stats = $ingestLocalCsv->run($file, [
                    'batch_size' => $maxRows,
                    'dry_run' => $dryRun,
                ]);

                $this->table(
                    ['Metric', 'Value'],
                    [
                        ['Rows Read', $stats['rows_read']],
                        ['Rows Written', $stats['rows_written']],
                        ['Rows Skipped', $stats['rows_skipped']],
                        ['Rejects', count($stats['rejects'])],
                    ]
                );

                // Show sample rejects if any
                if (count($stats['rejects']) > 0) {
                    $this->warn('Sample rejects (first 3):');
                    foreach (array_slice($stats['rejects'], 0, 3) as $reject) {
                        $this->line("  Row {$reject['row_number']}: {$reject['error']}");
                    }
                }

                // Aggregate stats
                $totalStats['rows_read'] += $stats['rows_read'];
                $totalStats['rows_written'] += $stats['rows_written'];
                $totalStats['rows_skipped'] += $stats['rows_skipped'];
                $totalStats['rejects'] = array_merge($totalStats['rejects'], $stats['rejects']);
            } catch (\Exception $e) {
                $this->error("Failed to process {$file}: ".$e->getMessage());
                $totalStats['errors']++;
            }
        }

        // Update run record
        if (! $dryRun && $run !== null) {
            $run->update([
                'status' => $totalStats['errors'] > 0 ? 'failed' : 'completed',
                'completed_at' => Carbon::now(),
                'rows_processed' => $totalStats['rows_read'],
                'rows_inserted' => $totalStats['rows_written'],
                'rows_updated' => 0,
                'errors' => $totalStats['errors'],
                'metrics_json' => [
                    'rows_skipped' => $totalStats['rows_skipped'],
                    'rejects_count' => count($totalStats['rejects']),
                    'files_processed' => count($files),
                ],
            ]);
        }

        // Display summary
        $this->newLine();
        $this->info('=== Summary ===');
        $this->table(
            ['Metric', 'Value'],
            [
                ['Files Processed', count($files)],
                ['Total Rows Read', $totalStats['rows_read']],
                ['Total Rows Written', $totalStats['rows_written']],
                ['Total Rows Skipped', $totalStats['rows_skipped']],
                ['Total Rejects', count($totalStats['rejects'])],
                ['Errors', $totalStats['errors']],
            ]
        );

        if ($dryRun) {
            $this->warn('DRY RUN: No data was persisted');
        }

        return $totalStats['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
