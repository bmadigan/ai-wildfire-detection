<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AiAuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * AiAuditLogger Service
 *
 * Centralized service for logging all AI operations including embeddings,
 * narrative generation, and groundedness evaluations.
 *
 * Provides complete audit trail for accountability and continuous improvement.
 */
class AiAuditLogger
{
    /**
     * Log an embedding generation operation.
     */
    public function logEmbedding(
        string $inputText,
        ?array $embedding,
        string $modelName,
        int $tokensInput,
        int $latencyMs,
        bool $success = true,
        ?string $errorMessage = null,
        ?Model $relatedModel = null
    ): AiAuditLog {
        $tokensTotal = $tokensInput;
        $costUsd = $this->calculateEmbeddingCost($tokensInput);

        return AiAuditLog::create([
            'event_type' => 'embedding',
            'model_name' => $modelName,
            'prompt_user' => $inputText,
            'response_json' => $embedding ? ['embedding' => 'Vector of '.count($embedding).' dimensions'] : null,
            'tokens_input' => $tokensInput,
            'tokens_output' => 0,
            'tokens_total' => $tokensTotal,
            'cost_usd' => $costUsd,
            'latency_ms' => $latencyMs,
            'success' => $success,
            'error_message' => $errorMessage,
            'related_model_type' => $relatedModel ? get_class($relatedModel) : null,
            'related_model_id' => $relatedModel?->id,
        ]);
    }

    /**
     * Log a narrative generation operation.
     */
    public function logNarrative(
        string $systemPrompt,
        string $userPrompt,
        ?string $responseText,
        ?array $responseJson,
        string $modelName,
        int $tokensInput,
        int $tokensOutput,
        int $latencyMs,
        ?array $contextUsed = null,
        bool $success = true,
        ?string $errorMessage = null,
        ?Model $relatedModel = null
    ): AiAuditLog {
        $tokensTotal = $tokensInput + $tokensOutput;
        $costUsd = $this->calculateNarrativeCost($tokensInput, $tokensOutput);

        return AiAuditLog::create([
            'event_type' => 'narrative',
            'model_name' => $modelName,
            'prompt_system' => $systemPrompt,
            'prompt_user' => $userPrompt,
            'response_text' => $responseText,
            'response_json' => $responseJson,
            'tokens_input' => $tokensInput,
            'tokens_output' => $tokensOutput,
            'tokens_total' => $tokensTotal,
            'cost_usd' => $costUsd,
            'latency_ms' => $latencyMs,
            'context_used' => $contextUsed,
            'success' => $success,
            'error_message' => $errorMessage,
            'related_model_type' => $relatedModel ? get_class($relatedModel) : null,
            'related_model_id' => $relatedModel?->id,
        ]);
    }

    /**
     * Log a groundedness evaluation operation.
     */
    public function logGroundednessEval(
        string $narrative,
        array $citations,
        float $groundednessScore,
        string $modelName,
        int $tokensInput,
        int $tokensOutput,
        int $latencyMs,
        bool $success = true,
        ?string $errorMessage = null,
        ?Model $relatedModel = null,
        ?array $metadata = null
    ): AiAuditLog {
        $tokensTotal = $tokensInput + $tokensOutput;
        $costUsd = $this->calculateNarrativeCost($tokensInput, $tokensOutput);

        return AiAuditLog::create([
            'event_type' => 'groundedness_eval',
            'model_name' => $modelName,
            'prompt_user' => $narrative,
            'response_json' => ['citations_verified' => count($citations)],
            'tokens_input' => $tokensInput,
            'tokens_output' => $tokensOutput,
            'tokens_total' => $tokensTotal,
            'cost_usd' => $costUsd,
            'latency_ms' => $latencyMs,
            'context_used' => $citations,
            'groundedness_score' => $groundednessScore,
            'success' => $success,
            'error_message' => $errorMessage,
            'related_model_type' => $relatedModel ? get_class($relatedModel) : null,
            'related_model_id' => $relatedModel?->id,
            'metadata_json' => $metadata,
        ]);
    }

    /**
     * Calculate cost for embedding operations.
     * Amazon Titan Embeddings pricing: ~$0.0001 per 1K tokens.
     */
    protected function calculateEmbeddingCost(int $tokens): float
    {
        return round(($tokens / 1000) * 0.0001, 6);
    }

    /**
     * Calculate cost for narrative/LLM operations.
     * Claude 3 Sonnet pricing (approximate):
     * - Input: $0.003 per 1K tokens
     * - Output: $0.015 per 1K tokens.
     */
    protected function calculateNarrativeCost(int $tokensInput, int $tokensOutput): float
    {
        $inputCost = ($tokensInput / 1000) * 0.003;
        $outputCost = ($tokensOutput / 1000) * 0.015;

        return round($inputCost + $outputCost, 6);
    }
}
