<?php

declare(strict_types=1);

namespace App\Actions\Vectors;

use App\Models\Asset;
use App\Models\EventIdx;
use Illuminate\Support\Collection;

/**
 * BuildRagContext Action
 *
 * Builds RAG (Retrieval-Augmented Generation) context for LLM prompt.
 * Combines event facts, asset facts, and retrieved similar narratives.
 */
class BuildRagContext
{
    /**
     * Build RAG context string for LLM prompt.
     *
     * @param  Collection<int, array>  $topKVectors
     */
    public function run(EventIdx $event, Asset $asset, Collection $topKVectors): string
    {
        $contextParts = [];

        // Event facts
        $eventRaw = $event->eventRaw;
        $contextParts[] = "## Fire Detection Event\n";
        $contextParts[] = "- Event ID: {$event->id}";
        $contextParts[] = "- Location: {$eventRaw->lat}°, {$eventRaw->lon}°";
        $contextParts[] = "- Time: {$eventRaw->acq_timestamp->format('Y-m-d H:i')} UTC";
        $contextParts[] = "- Quality: {$event->quality_bucket}";
        $contextParts[] = "- Confidence: {$eventRaw->confidence_num}%";
        if ($eventRaw->frp) {
            $contextParts[] = "- Fire Radiative Power: {$eventRaw->frp} MW";
        }
        $contextParts[] = "- Detection: {$eventRaw->instrument} on {$eventRaw->satellite}";
        $contextParts[] = '- Day/Night: '.($eventRaw->daynight === 'D' ? 'Daytime' : 'Nighttime');
        $contextParts[] = '';

        // Asset facts
        $contextParts[] = "## Monitored Asset\n";
        $contextParts[] = "- Name: {$asset->name}";
        $contextParts[] = "- Category: {$asset->category}";
        $contextParts[] = "- Location: {$asset->lat}°, {$asset->lon}°";
        $contextParts[] = "- Alert Radius: {$asset->radius_km_default} km";
        $contextParts[] = "- Contact: {$asset->contact_email}";

        // Policy overrides if any
        if ($asset->policy_json && count($asset->policy_json) > 0) {
            $contextParts[] = '- Custom Policy: '.json_encode($asset->policy_json);
        }
        $contextParts[] = '';

        // Retrieved similar event narratives
        if ($topKVectors->isNotEmpty()) {
            $contextParts[] = "## Similar Historical Events\n";
            foreach ($topKVectors as $index => $vector) {
                $contextParts[] = ($index + 1).'. (Similarity: '.round($vector['similarity'], 3).')';
                $contextParts[] = "   {$vector['source_text']}";
                $contextParts[] = '';
            }
        }

        return implode("\n", $contextParts);
    }
}
