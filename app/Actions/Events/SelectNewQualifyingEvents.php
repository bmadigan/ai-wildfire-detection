<?php

declare(strict_types=1);

namespace App\Actions\Events;

use App\Models\EventIdx;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * SelectNewQualifyingEvents Action
 *
 * Selects fire detection events that qualify for alert generation based on:
 * - Threshold filters (confidence, FRP, day/night)
 * - New events since last run
 * - Not already alerted
 */
class SelectNewQualifyingEvents
{
    /**
     * Select new qualifying events for alert generation.
     *
     * @param  array<string, mixed>  $thresholds
     */
    public function run(array $thresholds, ?Carbon $since = null): Collection
    {
        $query = EventIdx::with('eventRaw')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('alerts')
                    ->whereColumn('alerts.event_id', 'events_idx.id');
            });

        // Filter by quality bucket if confidence threshold provided
        if (isset($thresholds['confidence'])) {
            $confidence = $thresholds['confidence'];
            $qualityBucket = match (true) {
                $confidence >= 80 => 'high',
                $confidence >= 50 => 'med',
                default => 'low',
            };

            $query->where('quality_bucket', '>=', $qualityBucket);
        }

        // Filter by FRP if threshold provided
        if (isset($thresholds['frp'])) {
            $query->whereHas('eventRaw', function ($q) use ($thresholds) {
                $q->where('frp', '>=', $thresholds['frp']);
            });
        }

        // Filter by day/night if specified
        if (isset($thresholds['daynight']) && $thresholds['daynight'] !== null) {
            $query->whereHas('eventRaw', function ($q) use ($thresholds) {
                $q->where('daynight', $thresholds['daynight']);
            });
        }

        // Only get events since last run
        if ($since !== null) {
            $query->where('indexed_at', '>', $since);
        }

        return $query->orderBy('indexed_at', 'desc')->get();
    }
}
