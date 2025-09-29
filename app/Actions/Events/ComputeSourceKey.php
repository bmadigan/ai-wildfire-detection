<?php

declare(strict_types=1);

namespace App\Actions\Events;

/**
 * ComputeSourceKey Action
 *
 * Generates a consistent hash for deduplication of fire detection events.
 * Hash is computed from: acq_date, acq_time, lat, lon, satellite, instrument.
 */
class ComputeSourceKey
{
    /**
     * Compute a unique source key from CSV row data.
     *
     * @param  array<string, mixed>  $row
     */
    public function run(array $row): string
    {
        $components = [
            $row['acq_date'] ?? '',
            $row['acq_time'] ?? '',
            $row['latitude'] ?? $row['lat'] ?? '',
            $row['longitude'] ?? $row['lon'] ?? '',
            $row['satellite'] ?? '',
            $row['instrument'] ?? '',
        ];

        $concatenated = implode('|', $components);

        return hash('sha256', $concatenated);
    }
}
