<?php

declare(strict_types=1);

namespace App\Actions\Events;

use App\Models\EventRaw;
use Carbon\Carbon;

/**
 * IngestLocalCsv Action
 *
 * Ingests NASA FIRMS CSV files into the events_raw table.
 * Supports streaming for large files, checkpointing for resumability, and idempotent upserts.
 */
class IngestLocalCsv
{
    public function __construct(
        protected ComputeSourceKey $computeSourceKey,
        protected ValidateCsvRow $validateCsvRow
    ) {}

    /**
     * Ingest a local CSV file into events_raw table.
     *
     * @param  array<string, mixed>  $options
     * @return array{rows_read: int, rows_written: int, rows_skipped: int, rejects: array<int, array<string, mixed>>}
     */
    public function run(string $filepath, array $options = []): array
    {
        $batchSize = $options['batch_size'] ?? 1000;
        $checkpoint = $options['checkpoint'] ?? null;
        $dryRun = $options['dry_run'] ?? false;

        $stats = [
            'rows_read' => 0,
            'rows_written' => 0,
            'rows_skipped' => 0,
            'rejects' => [],
        ];

        if (! file_exists($filepath)) {
            throw new \InvalidArgumentException("File not found: {$filepath}");
        }

        $handle = fopen($filepath, 'r');
        if ($handle === false) {
            throw new \RuntimeException("Failed to open file: {$filepath}");
        }

        try {
            // Read headers
            $headers = fgetcsv($handle);
            if ($headers === false || count($headers) === 0) {
                throw new \RuntimeException("Failed to read CSV headers from: {$filepath}");
            }

            // Normalize headers to lowercase
            $headers = array_map('strtolower', $headers);

            $batch = [];
            $rowNumber = 0;

            // Skip to checkpoint if resuming
            if ($checkpoint !== null && is_int($checkpoint)) {
                while ($rowNumber < $checkpoint && fgetcsv($handle) !== false) {
                    $rowNumber++;
                }
            }

            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;
                $stats['rows_read']++;

                // Combine headers with row values
                if (count($row) !== count($headers)) {
                    $stats['rejects'][] = [
                        'row_number' => $rowNumber,
                        'error' => 'Column count mismatch',
                        'data' => $row,
                    ];

                    continue;
                }

                $rowData = array_combine($headers, $row);

                // Validate row
                $validation = $this->validateCsvRow->run($rowData, $headers);
                if (! $validation['valid']) {
                    $stats['rejects'][] = [
                        'row_number' => $rowNumber,
                        'error' => implode('; ', $validation['errors']),
                        'data' => $rowData,
                    ];

                    continue;
                }

                // Compute source key
                $sourceKey = $this->computeSourceKey->run($rowData);

                // Check if already exists (skip in dry-run)
                if (! $dryRun && EventRaw::where('source_key', $sourceKey)->exists()) {
                    $stats['rows_skipped']++;

                    continue;
                }

                // Prepare record
                $record = $this->prepareRecord($rowData, $sourceKey, basename($filepath), $rowNumber);

                if (! $dryRun) {
                    $batch[] = $record;

                    // Batch insert when reaching batch size
                    if (count($batch) >= $batchSize) {
                        $this->insertBatch($batch);
                        $stats['rows_written'] += count($batch);
                        $batch = [];
                    }
                } else {
                    $stats['rows_written']++;
                }
            }

            // Insert remaining batch
            if (! $dryRun && count($batch) > 0) {
                $this->insertBatch($batch);
                $stats['rows_written'] += count($batch);
            }
        } finally {
            fclose($handle);
        }

        return $stats;
    }

    /**
     * Prepare a database record from CSV row.
     *
     * @param  array<string, mixed>  $rowData
     * @return array<string, mixed>
     */
    protected function prepareRecord(array $rowData, string $sourceKey, string $filename, int $rowNumber): array
    {
        // Parse acquisition timestamp
        $acqDate = $rowData['acq_date'];
        $acqTime = $rowData['acq_time'];
        $acqTimestamp = Carbon::createFromFormat('Y-m-d Hi', "{$acqDate} {$acqTime}", 'UTC');

        // Get known columns
        $lat = $rowData['latitude'] ?? $rowData['lat'];
        $lon = $rowData['longitude'] ?? $rowData['lon'];
        $confidence = $rowData['confidence'] ?? null;
        $frp = $rowData['frp'] ?? null;

        // Normalize confidence to 0-100 scale
        $confidenceNum = $this->normalizeConfidence($confidence);

        // Extract known columns
        $knownColumns = [
            'acq_date', 'acq_time', 'latitude', 'longitude', 'lat', 'lon',
            'satellite', 'instrument', 'confidence', 'version', 'frp', 'daynight',
        ];

        // Store unknown columns in misc_json
        $miscData = [];
        foreach ($rowData as $key => $value) {
            if (! in_array($key, $knownColumns)) {
                $miscData[$key] = $value;
            }
        }

        return [
            'source_key' => $sourceKey,
            'filename' => $filename,
            'row_number' => $rowNumber,
            'acq_timestamp' => $acqTimestamp,
            'lat' => $lat,
            'lon' => $lon,
            'satellite' => $rowData['satellite'] ?? null,
            'instrument' => $rowData['instrument'] ?? null,
            'version' => $rowData['version'] ?? null,
            'confidence_num' => $confidenceNum,
            'frp' => $frp,
            'daynight' => $rowData['daynight'] ?? null,
            'misc_json' => count($miscData) > 0 ? json_encode($miscData) : null,
            'ingested_at' => Carbon::now(),
        ];
    }

    /**
     * Normalize confidence value to 0-100 scale.
     */
    protected function normalizeConfidence(mixed $confidence): ?int
    {
        if ($confidence === null || $confidence === '') {
            return null;
        }

        // Handle nominal/high/low strings
        if (is_string($confidence)) {
            return match (strtolower($confidence)) {
                'low', 'l' => 30,
                'nominal', 'n', 'med', 'medium' => 70,
                'high', 'h' => 90,
                default => is_numeric($confidence) ? (int) $confidence : null,
            };
        }

        return is_numeric($confidence) ? (int) $confidence : null;
    }

    /**
     * Insert a batch of records.
     *
     * @param  array<int, array<string, mixed>>  $batch
     */
    protected function insertBatch(array $batch): void
    {
        EventRaw::insert($batch);
    }
}
