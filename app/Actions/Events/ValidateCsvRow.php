<?php

declare(strict_types=1);

namespace App\Actions\Events;

/**
 * ValidateCsvRow Action
 *
 * Validates a CSV row from NASA FIRMS data feed.
 * Checks for required columns, valid coordinate ranges, and proper date/time formats.
 */
class ValidateCsvRow
{
    /**
     * Validate a CSV row against expected schema.
     *
     * @param  array<string, mixed>  $row
     * @param  array<int, string>  $headers
     * @return array{valid: bool, errors: array<int, string>}
     */
    public function run(array $row, array $headers): array
    {
        $errors = [];

        // Check required columns
        $requiredColumns = ['latitude', 'longitude', 'acq_date', 'acq_time', 'satellite', 'instrument'];

        // Support both 'latitude'/'longitude' and 'lat'/'lon' formats
        $altColumns = [
            'latitude' => 'lat',
            'longitude' => 'lon',
        ];

        foreach ($requiredColumns as $column) {
            $hasColumn = isset($row[$column]) && $row[$column] !== '';
            $hasAlt = isset($altColumns[$column]) && isset($row[$altColumns[$column]]) && $row[$altColumns[$column]] !== '';

            if (! $hasColumn && ! $hasAlt) {
                $errors[] = "Missing required column: {$column}";
            }
        }

        // Validate latitude range
        $lat = $row['latitude'] ?? $row['lat'] ?? null;
        if ($lat !== null && (! is_numeric($lat) || $lat < -90 || $lat > 90)) {
            $errors[] = "Invalid latitude: {$lat} (must be between -90 and 90)";
        }

        // Validate longitude range
        $lon = $row['longitude'] ?? $row['lon'] ?? null;
        if ($lon !== null && (! is_numeric($lon) || $lon < -180 || $lon > 180)) {
            $errors[] = "Invalid longitude: {$lon} (must be between -180 and 180)";
        }

        // Validate acq_date format (YYYY-MM-DD)
        $acqDate = $row['acq_date'] ?? null;
        if ($acqDate !== null && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $acqDate)) {
            $errors[] = "Invalid acq_date format: {$acqDate} (expected YYYY-MM-DD)";
        }

        // Validate acq_time format (HHMM)
        $acqTime = $row['acq_time'] ?? null;
        if ($acqTime !== null && ! preg_match('/^\d{4}$/', $acqTime)) {
            $errors[] = "Invalid acq_time format: {$acqTime} (expected HHMM)";
        }

        return [
            'valid' => count($errors) === 0,
            'errors' => $errors,
        ];
    }
}
