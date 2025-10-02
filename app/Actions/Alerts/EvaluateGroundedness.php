<?php

declare(strict_types=1);

namespace App\Actions\Alerts;

use App\Models\EventIdx;
use App\Services\AiAuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * EvaluateGroundedness Action
 *
 * Validates that alert narratives are properly grounded
 * in factual event data with valid citations.
 * Logs groundedness evaluations to AI audit log.
 */
class EvaluateGroundedness
{
    public function __construct(
        protected AiAuditLogger $auditLogger
    ) {}

    /**
     * Evaluate groundedness of alert narrative.
     *
     * @param  array{explanation_text: string, citations: array}  $alertData
     * @return array{grounded: bool, issues: array, groundedness_score: float}
     */
    public function run(array $alertData, EventIdx $event, ?Model $relatedAlert = null): array
    {
        $startTime = now();
        $issues = [];

        // Validate citations exist and are well-formed
        if (! isset($alertData['citations']) || ! is_array($alertData['citations'])) {
            $issues[] = 'No citations provided';

            return [
                'grounded' => false,
                'issues' => $issues,
                'groundedness_score' => 0.0,
            ];
        }

        $citations = $alertData['citations'];

        // Check for empty citations
        if (empty($citations)) {
            $issues[] = 'Citations array is empty';
        }

        // Extract cited event IDs
        $citedEventIds = [];
        foreach ($citations as $citation) {
            if (! isset($citation['source_event_id'])) {
                $issues[] = 'Citation missing source_event_id: '.json_encode($citation);

                continue;
            }

            $citedEventIds[] = $citation['source_event_id'];

            // Check citation has fact description
            if (! isset($citation['fact']) || empty($citation['fact'])) {
                $issues[] = "Citation for event {$citation['source_event_id']} missing fact description";
            }
        }

        // Validate all cited event IDs exist in database
        if (! empty($citedEventIds)) {
            $validEventIds = EventIdx::whereIn('id', $citedEventIds)->pluck('id')->toArray();
            $invalidEventIds = array_diff($citedEventIds, $validEventIds);

            if (! empty($invalidEventIds)) {
                foreach ($invalidEventIds as $invalidId) {
                    $issues[] = "Cited event ID {$invalidId} does not exist in database";
                }
            }
        }

        // Check that main event is cited (it should be the primary source)
        if (! in_array($event->id, $citedEventIds)) {
            $issues[] = "Primary event ID {$event->id} is not cited in the narrative";
        }

        // Calculate groundedness score
        $groundednessScore = $this->calculateGroundednessScore($alertData, $citations, $issues);

        // Determine if grounded (threshold: 0.7)
        $grounded = empty($issues) && $groundednessScore >= 0.7;

        // Log groundedness evaluation
        $latencyMs = (int) $startTime->diffInMilliseconds(now());

        $this->auditLogger->logGroundednessEval(
            narrative: $alertData['explanation_text'] ?? '',
            citations: $citations,
            groundednessScore: $groundednessScore,
            modelName: 'rule-based-evaluation',
            tokensInput: (int) (strlen($alertData['explanation_text'] ?? '') / 4),
            tokensOutput: 0,
            latencyMs: $latencyMs,
            success: true,
            errorMessage: null,
            relatedModel: $relatedAlert,
            metadata: [
                'grounded' => $grounded,
                'issues_count' => count($issues),
                'issues' => $issues,
                'citations_count' => count($citations),
            ]
        );

        return [
            'grounded' => $grounded,
            'issues' => $issues,
            'groundedness_score' => $groundednessScore,
        ];
    }

    /**
     * Calculate groundedness score based on citation quality.
     */
    protected function calculateGroundednessScore(array $alertData, array $citations, array $issues): float
    {
        // Start with base score of 1.0
        $score = 1.0;

        // Penalize if no citations
        if (empty($citations)) {
            return 0.0;
        }

        // Penalize for each issue (0.2 per issue, max -0.8)
        $issuePenalty = min(count($issues) * 0.2, 0.8);
        $score -= $issuePenalty;

        // Check citation density in explanation text
        if (isset($alertData['explanation_text'])) {
            $text = $alertData['explanation_text'];
            $textLength = strlen($text);

            // Count citation markers in text [event_123]
            preg_match_all('/\[event_\d+\]/', $text, $matches);
            $citationMarkersCount = count($matches[0]);

            // Expect at least 1 citation per 200 characters
            $expectedCitations = max(1, floor($textLength / 200));
            if ($citationMarkersCount < $expectedCitations) {
                $score -= 0.1; // Penalize for insufficient citation density
            }

            // Bonus for good citation density
            if ($citationMarkersCount >= $expectedCitations * 1.5) {
                $score += 0.1;
            }
        }

        // Ensure score is between 0.0 and 1.0
        return max(0.0, min(1.0, $score));
    }
}
