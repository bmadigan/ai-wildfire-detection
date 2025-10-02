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
                            {--pattern= : File pattern to match (default: *.csv)}
                            {--max-rows=1000 : Batch size for database inserts}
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

        // Handle case where options return arrays
        if (is_array($directory)) {
            $directory = $directory[0] ?? null;
        }

        if (is_array($pattern)) {
            $pattern = $pattern[0] ?? null;
        }

        // Set defaults
        if ($directory === null || $directory === '') {
            $this->error('Please specify --dir option');

            return self::FAILURE;
        }

        if ($pattern === null || $pattern === '') {
            $pattern = '*.csv';
        }

        // Ensure values are strings
        $directory = (string) $directory;
        $pattern = (string) $pattern;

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
                'row_counts_json' => [
                    'read' => 0,
                    'written' => 0,
                    'skipped' => 0,
                    'rejects' => 0,
                ],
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
                'finished_at' => Carbon::now(),
                'row_counts_json' => [
                    'read' => $totalStats['rows_read'],
                    'written' => $totalStats['rows_written'],
                    'skipped' => $totalStats['rows_skipped'],
                    'rejects' => count($totalStats['rejects']),
                    'errors' => $totalStats['errors'],
                    'files_processed' => count($files),
                ],
                'error_json' => $totalStats['errors'] > 0 ? [
                    'error_count' => $totalStats['errors'],
                    'message' => 'Some files failed to process',
                ] : null,
            ]);

            // Fire CsvFileIngested event to trigger automated pipeline
            if ($totalStats['rows_written'] > 0 && $totalStats['errors'] === 0) {
                $this->info('Triggering automated pipeline...');
                \App\Events\CsvFileIngested::dispatch(
                    implode(', ', array_map('basename', $files)),
                    $totalStats['rows_written'],
                    $run->id
                );
            }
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
