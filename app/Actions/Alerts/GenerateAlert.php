<?php

declare(strict_types=1);

namespace App\Actions\Alerts;

use App\Actions\Assets\ComputeNearestAssets;
use App\Actions\Vectors\BuildRagContext;
use App\Actions\Vectors\EmbedText;
use App\Actions\Vectors\SearchVectors;
use App\Models\Alert;
use App\Models\Asset;
use App\Models\EventIdx;
use Illuminate\Support\Facades\Log;

/**
 * GenerateAlert Action
 *
 * Main orchestrator for alert generation pipeline.
 * Combines event detection, RAG context, LLM composition, and groundedness validation.
 */
class GenerateAlert
{
    public function __construct(
        protected ComputeNearestAssets $computeNearestAssets,
        protected EmbedText $embedText,
        protected SearchVectors $searchVectors,
        protected BuildRagContext $buildRagContext,
        protected ComposeAlertNarrative $composeNarrative,
        protected EvaluateGroundedness $evaluateGroundedness
    ) {}

    /**
     * Generate alert for an event-asset pair.
     *
     * @throws \Exception
     */
    public function run(EventIdx $event, Asset $asset): ?Alert
    {
        // 1. Check if alert already exists (idempotency)
        $existingAlert = Alert::where('event_id', $event->id)
            ->where('asset_id', $asset->id)
            ->first();

        if ($existingAlert !== null) {
            Log::info('Alert already exists', [
                'event_id' => $event->id,
                'asset_id' => $asset->id,
                'alert_id' => $existingAlert->id,
            ]);

            return $existingAlert;
        }

        // 2. Compute distance
        $distanceKm = $this->haversineDistance(
            $event->eventRaw->lat,
            $event->eventRaw->lon,
            $asset->lat,
            $asset->lon
        );

        // Skip if asset is outside alert radius
        if ($distanceKm > $asset->radius_km_default) {
            Log::info('Asset outside alert radius', [
                'event_id' => $event->id,
                'asset_id' => $asset->id,
                'distance_km' => $distanceKm,
                'radius_km' => $asset->radius_km_default,
            ]);

            return null;
        }

        try {
            // 3. Generate embedding for event and search for similar historical events
            $eventText = $event->text_explainer ?? $this->buildEventText($event);
            $queryVector = $this->embedText->run($eventText);

            // 4. Search for similar vectors (RAG)
            $topK = config('wildfire.rag.top_k', 10);
            $topKVectors = $this->searchVectors->run($queryVector, $topK);

            // 5. Build RAG context
            $ragContext = $this->buildRagContext->run($event, $asset, $topKVectors);

            // 6. Compose narrative via LLM
            $narrativeData = $this->composeNarrative->run($event, $asset, $ragContext, $distanceKm);

            // 7. Evaluate groundedness
            $groundednessResult = $this->evaluateGroundedness->run($narrativeData, $event);

            if (! $groundednessResult['grounded']) {
                Log::warning('Alert narrative not grounded', [
                    'event_id' => $event->id,
                    'asset_id' => $asset->id,
                    'issues' => $groundednessResult['issues'],
                    'score' => $groundednessResult['groundedness_score'],
                ]);

                return null;
            }

            // 8. Create Alert record
            $alert = Alert::create([
                'event_id' => $event->id,
                'asset_id' => $asset->id,
                'distance_km' => $distanceKm,
                'severity' => $narrativeData['severity'],
                'explanation_text' => $narrativeData['explanation_text'],
                'citations_json' => $narrativeData['citations'],
                'structured_json' => $narrativeData['structured_json'],
                'groundedness_score' => $groundednessResult['groundedness_score'] ?? 1.0,
                'tokens_in' => $narrativeData['tokens_in'],
                'tokens_out' => $narrativeData['tokens_out'],
                'llm_latency_ms' => $narrativeData['llm_latency_ms'],
            ]);

            Log::info('Alert generated successfully', [
                'alert_id' => $alert->id,
                'event_id' => $event->id,
                'asset_id' => $asset->id,
                'severity' => $alert->severity,
                'distance_km' => $distanceKm,
            ]);

            return $alert;
        } catch (\Exception $e) {
            Log::error('Failed to generate alert', [
                'event_id' => $event->id,
                'asset_id' => $asset->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Build event text for embedding if explanation_text is not available.
     */
    protected function buildEventText(EventIdx $event): string
    {
        $eventRaw = $event->eventRaw;

        return "Fire detection at {$eventRaw->lat}°, {$eventRaw->lon}° on {$eventRaw->acq_timestamp->format('Y-m-d H:i')} UTC. "
            ."Confidence: {$eventRaw->confidence_num}%, FRP: {$eventRaw->frp} MW, "
            ."Instrument: {$eventRaw->instrument} on {$eventRaw->satellite}. "
            ."Quality: {$event->quality_bucket}";
    }

    /**
     * Calculate great-circle distance using Haversine formula.
     */
    protected function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // Earth's radius in kilometers

        $lat1Rad = deg2rad($lat1);
        $lon1Rad = deg2rad($lon1);
        $lat2Rad = deg2rad($lat2);
        $lon2Rad = deg2rad($lon2);

        $deltaLat = $lat2Rad - $lat1Rad;
        $deltaLon = $lon2Rad - $lon1Rad;

        $a = sin($deltaLat / 2) * sin($deltaLat / 2) +
            cos($lat1Rad) * cos($lat2Rad) *
            sin($deltaLon / 2) * sin($deltaLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
