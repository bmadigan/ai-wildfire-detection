<?php

declare(strict_types=1);

namespace App\Actions\Assets;

use App\Models\Asset;
use App\Models\EventIdx;
use Illuminate\Support\Collection;

/**
 * ComputeNearestAssets Action
 *
 * Computes great-circle distance (Haversine formula) from a fire detection event
 * to all active assets, returning only those within their alert radius.
 */
class ComputeNearestAssets
{
    /**
     * Find all active assets within their alert radius of the event.
     *
     * @return Collection<int, array{asset: Asset, distance_km: float}>
     */
    public function run(EventIdx $event): Collection
    {
        $eventRaw = $event->eventRaw;

        if ($eventRaw === null) {
            return collect();
        }

        $eventLat = $eventRaw->lat;
        $eventLon = $eventRaw->lon;

        $nearestAssets = Asset::where('active', true)
            ->get()
            ->map(function (Asset $asset) use ($eventLat, $eventLon) {
                $distance = $this->haversineDistance(
                    $eventLat,
                    $eventLon,
                    $asset->lat,
                    $asset->lon
                );

                return [
                    'asset' => $asset,
                    'distance_km' => $distance,
                ];
            })
            ->filter(function ($item) {
                return $item['distance_km'] <= $item['asset']->radius_km_default;
            })
            ->sortBy('distance_km')
            ->values();

        return $nearestAssets;
    }

    /**
     * Calculate great-circle distance between two points using Haversine formula.
     *
     * @return float Distance in kilometers
     */
    protected function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // Earth's radius in kilometers

        // Convert degrees to radians
        $lat1Rad = deg2rad($lat1);
        $lon1Rad = deg2rad($lon1);
        $lat2Rad = deg2rad($lat2);
        $lon2Rad = deg2rad($lon2);

        // Haversine formula
        $deltaLat = $lat2Rad - $lat1Rad;
        $deltaLon = $lon2Rad - $lon1Rad;

        $a = sin($deltaLat / 2) * sin($deltaLat / 2) +
            cos($lat1Rad) * cos($lat2Rad) *
            sin($deltaLon / 2) * sin($deltaLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
