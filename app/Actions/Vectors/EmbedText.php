<?php

declare(strict_types=1);

namespace App\Actions\Vectors;

use App\Models\Vector;
use App\Services\AiAuditLogger;
use Bmadigan\Overpass\Facades\Overpass;
use Illuminate\Database\Eloquent\Model;

/**
 * EmbedText Action
 *
 * Generates vector embeddings for text using Overpass Python bridge.
 * Logs all embedding operations to AI audit log.
 */
class EmbedText
{
    public function __construct(
        protected AiAuditLogger $auditLogger
    ) {}

    /**
     * Embed text into a vector representation.
     *
     * @return array<int, float>
     *
     * @throws \Exception
     */
    public function run(string $text, ?Model $relatedModel = null): array
    {
        $startTime = now();
        $success = false;
        $embedding = null;
        $errorMessage = null;

        try {
            // Call Python via Overpass
            $result = Overpass::execute('embed', ['text' => $text]);

            // Extract embedding from Overpass response format
            $embedding = $result['data']['result'] ?? $result['result'] ?? $result;
            $success = true;

            return $embedding;
        } catch (\Exception $e) {
            $errorMessage = $e->getMessage();

            throw $e;
        } finally {
            // Always log the operation (success or failure)
            $latencyMs = (int) $startTime->diffInMilliseconds(now());
            $tokensEstimate = (int) (strlen($text) / 4); // Rough estimate: ~4 chars per token

            $this->auditLogger->logEmbedding(
                inputText: $text,
                embedding: $embedding,
                modelName: config('wildfire.embedding.model', 'all-MiniLM-L6-v2'),
                tokensInput: $tokensEstimate,
                latencyMs: $latencyMs,
                success: $success,
                errorMessage: $errorMessage,
                relatedModel: $relatedModel
            );
        }
    }
}
