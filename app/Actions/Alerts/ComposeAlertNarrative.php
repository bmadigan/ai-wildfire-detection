<?php

declare(strict_types=1);

namespace App\Actions\Alerts;

use App\Models\Alert;
use App\Models\Asset;
use App\Models\EventIdx;
use App\Services\AiAuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * ComposeAlertNarrative Action
 *
 * Generates alert narratives using rule-based templates.
 * Produces grounded, concise risk guidance based on event data and RAG context.
 * Logs all operations to AI audit log.
 */
class ComposeAlertNarrative
{
    public function __construct(
        protected AiAuditLogger $auditLogger
    ) {}

    /**
     * Generate alert narrative using template-based composition.
     *
     * @return array{explanation_text: string, severity: string, citations: array, structured_json: array, tokens_in: int, tokens_out: int, llm_latency_ms: int}
     *
     * @throws \Exception
     */
    public function run(EventIdx $event, Asset $asset, string $ragContext, float $distanceKm, ?Model $relatedAlert = null): array
    {
        $startTime = microtime(true);
        $eventRaw = $event->eventRaw;

        // Calculate severity based on distance and fire intensity
        $severity = $this->calculateSeverity($distanceKm, $eventRaw->frp, $eventRaw->confidence_num, $asset);

        // Build template-based narrative
        $explanationText = $this->buildNarrative($event, $asset, $distanceKm, $severity);

        // Build structured data
        $structuredJson = $this->buildStructuredData($event, $asset, $distanceKm, $severity);

        // Build citations
        $citations = [
            [
                'source_event_id' => $event->id,
                'fact' => 'Primary fire detection event',
            ],
        ];

        $endTime = microtime(true);
        $latencyMs = (int) (($endTime - $startTime) * 1000);

        // Log narrative generation
        $this->auditLogger->logNarrative(
            systemPrompt: 'Template-based alert composition',
            userPrompt: "Event: {$event->id}, Asset: {$asset->id}, Distance: {$distanceKm}km",
            responseText: $explanationText,
            responseJson: [
                'severity' => $severity,
                'citations' => $citations,
                'structured_json' => $structuredJson,
            ],
            modelName: 'rule-based-template',
            tokensInput: 0,
            tokensOutput: (int) (strlen($explanationText) / 4),
            latencyMs: $latencyMs,
            contextUsed: ['rag_context' => $ragContext],
            success: true,
            errorMessage: null,
            relatedModel: $relatedAlert
        );

        return [
            'explanation_text' => $explanationText,
            'severity' => $severity,
            'citations' => $citations,
            'structured_json' => $structuredJson,
            'tokens_in' => 0,
            'tokens_out' => (int) (strlen($explanationText) / 4),
            'llm_latency_ms' => $latencyMs,
        ];
    }

    /**
     * Calculate alert severity based on fire characteristics.
     */
    protected function calculateSeverity(float $distanceKm, float $frp, int $confidence, Asset $asset): string
    {
        // Severity factors:
        // 1. Distance from asset (closer = more severe)
        // 2. Fire Radiative Power (higher = more severe)
        // 3. Confidence level (higher = more severe)
        // 4. Asset category (critical infrastructure = more sensitive)

        $score = 0;

        // Distance scoring (max 40 points)
        if ($distanceKm < 10) {
            $score += 40;
        } elseif ($distanceKm < 20) {
            $score += 30;
        } elseif ($distanceKm < 30) {
            $score += 20;
        } else {
            $score += 10;
        }

        // FRP scoring (max 30 points)
        if ($frp >= 50) {
            $score += 30;
        } elseif ($frp >= 30) {
            $score += 20;
        } elseif ($frp >= 15) {
            $score += 10;
        } else {
            $score += 5;
        }

        // Confidence scoring (max 20 points)
        if ($confidence >= 90) {
            $score += 20;
        } elseif ($confidence >= 75) {
            $score += 15;
        } else {
            $score += 10;
        }

        // Asset category modifier (max 10 points)
        $categoryModifier = match ($asset->category) {
            'substation' => 10,  // Critical infrastructure
            'depot' => 8,
            'park' => 5,
            default => 5,
        };
        $score += $categoryModifier;

        // Determine severity level
        if ($score >= 70) {
            return 'high';
        } elseif ($score >= 40) {
            return 'med';
        } else {
            return 'low';
        }
    }

    /**
     * Build narrative text using templates.
     */
    protected function buildNarrative(EventIdx $event, Asset $asset, float $distanceKm, string $severity): string
    {
        $eventRaw = $event->eventRaw;
        $emoji = match ($severity) {
            'high' => '🔥',
            'med' => '⚠️',
            'low' => 'ℹ️',
            default => '🔥',
        };

        $severityLabel = strtoupper($severity);
        $timeFormatted = $eventRaw->acq_timestamp->format('F j, Y \a\t g:i A').' UTC';
        $actions = $this->getRecommendedActions($severity, $asset->category, $distanceKm);
        $actionsText = implode("\n", array_map(fn ($a) => "• {$a}", $actions));

        return <<<NARRATIVE
{$emoji} WILDFIRE ALERT - {$severityLabel} SEVERITY

A wildfire has been detected approximately {$distanceKm} km from {$asset->name} [event_{$event->id}].

DETECTION DETAILS:
Location: {$eventRaw->lat}°N, {$eventRaw->lon}°W
Detection Time: {$timeFormatted}
Fire Intensity: {$eventRaw->frp} MW (Fire Radiative Power)
Detection Confidence: {$eventRaw->confidence_num}%
Satellite: {$eventRaw->satellite} ({$eventRaw->instrument})
Quality Assessment: {$event->quality_bucket}

ASSET INFORMATION:
Name: {$asset->name}
Type: {$asset->category}
Alert Radius: {$asset->radius_km_default} km
Distance to Fire: {$distanceKm} km

RECOMMENDED ACTIONS:
{$actionsText}

This alert was generated automatically based on satellite fire detection data. Contact {$asset->contact_email} for further coordination.
NARRATIVE;
    }

    /**
     * Get recommended actions based on severity and asset type.
     *
     * @return array<string>
     */
    protected function getRecommendedActions(string $severity, string $category, float $distanceKm): array
    {
        $actions = [];

        if ($severity === 'high') {
            $actions[] = 'IMMEDIATE: Activate emergency response protocols';
            $actions[] = 'Notify all personnel and stakeholders';
            $actions[] = 'Monitor fire progression closely via satellite and ground reports';

            if ($category === 'substation') {
                $actions[] = 'Prepare for potential power infrastructure protection measures';
                $actions[] = 'Coordinate with fire departments for asset defense';
            } elseif ($category === 'park') {
                $actions[] = 'Consider visitor evacuation if conditions worsen';
                $actions[] = 'Close affected access roads and trails';
            } elseif ($category === 'depot') {
                $actions[] = 'Secure equipment and prepare for rapid deployment if needed';
            }
        } elseif ($severity === 'med') {
            $actions[] = 'Monitor fire activity for changes in size or direction';
            $actions[] = 'Brief response teams and ensure readiness';
            $actions[] = 'Review evacuation and protection plans';

            if ($distanceKm < 20) {
                $actions[] = 'Prepare for potential escalation to HIGH severity';
            }
        } else {
            $actions[] = 'Continue routine monitoring of fire activity';
            $actions[] = 'No immediate action required at this time';
            $actions[] = 'Re-evaluate if fire moves closer or intensifies';
        }

        return $actions;
    }

    /**
     * Build structured data for alert.
     *
     * @return array<string, mixed>
     */
    protected function buildStructuredData(EventIdx $event, Asset $asset, float $distanceKm, string $severity): array
    {
        $eventRaw = $event->eventRaw;

        return [
            'when' => $eventRaw->acq_timestamp->toIso8601String(),
            'where' => [
                'lat' => $eventRaw->lat,
                'lon' => $eventRaw->lon,
                'distance_from_asset_km' => round($distanceKm, 2),
            ],
            'fire_characteristics' => [
                'frp' => $eventRaw->frp,
                'confidence' => $eventRaw->confidence_num,
                'quality' => $event->quality_bucket,
                'instrument' => $eventRaw->instrument,
                'satellite' => $eventRaw->satellite,
            ],
            'asset' => [
                'name' => $asset->name,
                'category' => $asset->category,
                'alert_radius_km' => $asset->radius_km_default,
            ],
            'actions' => $this->getRecommendedActions($severity, $asset->category, $distanceKm),
        ];
    }
}
