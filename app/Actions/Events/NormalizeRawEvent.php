<?php

declare(strict_types=1);

namespace App\Actions\Events;

use App\Models\EventIdx;
use App\Models\EventRaw;
use Carbon\Carbon;

/**
 * NormalizeRawEvent Action
 *
 * Transforms raw fire detection events into normalized indexed records.
 * Computes quality buckets, geohashes, and explanatory text for RAG embeddings.
 */
class NormalizeRawEvent
{
    /**
     * Normalize a raw event into an indexed event.
     */
    public function run(EventRaw $event): EventIdx
    {
        // Derive quality bucket from confidence
        $qualityBucket = $this->deriveQualityBucket($event->confidence_num);

        // Compute geohash (5 characters for ~5km precision)
        $geohash = $this->computeGeohash($event->lat, $event->lon, 5);

        // Build text explainer for RAG embeddings
        $textExplainer = $this->buildTextExplainer($event);

        // Create or update events_idx record
        return EventIdx::updateOrCreate(
            ['id' => $event->id],
            [
                'geohash5' => $geohash,
                'quality_bucket' => $qualityBucket,
                'text_explainer' => $textExplainer,
                'indexed_at' => Carbon::now(),
            ]
        );
    }

    /**
     * Derive quality bucket from confidence number.
     */
    protected function deriveQualityBucket(?int $confidence): string
    {
        if ($confidence === null) {
            return 'low';
        }

        return match (true) {
            $confidence >= 80 => 'high',
            $confidence >= 50 => 'med',
            default => 'low',
        };
    }

    /**
     * Compute geohash for spatial indexing.
     *
     * Simplified geohash implementation for 5-character precision (~5km).
     */
    protected function computeGeohash(float $lat, float $lon, int $precision = 5): string
    {
        $base32 = '0123456789bcdefghjkmnpqrstuvwxyz';
        $bits = 0;
        $bit = 0;
        $ch = 0;
        $geohash = '';

        $latRange = [-90.0, 90.0];
        $lonRange = [-180.0, 180.0];

        while (strlen($geohash) < $precision) {
            if ($bit % 2 === 0) {
                // Longitude
                $mid = ($lonRange[0] + $lonRange[1]) / 2;
                if ($lon > $mid) {
                    $ch |= (1 << (4 - $bits));
                    $lonRange[0] = $mid;
                } else {
                    $lonRange[1] = $mid;
                }
            } else {
                // Latitude
                $mid = ($latRange[0] + $latRange[1]) / 2;
                if ($lat > $mid) {
                    $ch |= (1 << (4 - $bits));
                    $latRange[0] = $mid;
                } else {
                    $latRange[1] = $mid;
                }
            }

            $bits++;
            $bit++;

            if ($bits === 5) {
                $geohash .= $base32[$ch];
                $bits = 0;
                $ch = 0;
            }
        }

        return $geohash;
    }

    /**
     * Build explanatory text for RAG embeddings.
     */
    protected function buildTextExplainer(EventRaw $event): string
    {
        $parts = [];

        // Instrument and satellite
        if ($event->instrument && $event->satellite) {
            $parts[] = "{$event->instrument} on {$event->satellite}";
        }

        // Version
        if ($event->version) {
            $parts[] = "version {$event->version}";
        }

        // Confidence
        if ($event->confidence_num !== null) {
            $parts[] = "confidence {$event->confidence_num}%";
        }

        // FRP
        if ($event->frp !== null) {
            $parts[] = "FRP {$event->frp} MW";
        }

        // Day/Night
        if ($event->daynight) {
            $daynight = $event->daynight === 'D' ? 'daytime' : 'nighttime';
            $parts[] = $daynight;
        }

        // Coordinates
        $parts[] = sprintf('at %.4f°, %.4f°', $event->lat, $event->lon);

        // Date
        if ($event->acq_timestamp) {
            $parts[] = 'detected '.$event->acq_timestamp->format('Y-m-d H:i').' UTC';
        }

        return implode(', ', $parts);
    }
}
