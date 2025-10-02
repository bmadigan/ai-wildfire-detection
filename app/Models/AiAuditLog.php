<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * AiAuditLog Model
 *
 * Complete audit trail for all AI operations including embeddings,
 * narrative generation, and groundedness evaluations.
 */
class AiAuditLog extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'ai_audit_logs';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'event_type',
        'model_name',
        'model_version',
        'prompt_system',
        'prompt_user',
        'response_text',
        'response_json',
        'tokens_input',
        'tokens_output',
        'tokens_total',
        'cost_usd',
        'latency_ms',
        'context_used',
        'groundedness_score',
        'success',
        'error_message',
        'related_model_type',
        'related_model_id',
        'metadata_json',
    ];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'response_json' => 'array',
            'context_used' => 'array',
            'metadata_json' => 'array',
            'success' => 'boolean',
            'tokens_input' => 'integer',
            'tokens_output' => 'integer',
            'tokens_total' => 'integer',
            'cost_usd' => 'decimal:6',
            'groundedness_score' => 'decimal:4',
            'latency_ms' => 'integer',
        ];
    }

    /**
     * Get the owning relatable model (Alert, Vector, etc.).
     */
    public function relatable(): MorphTo
    {
        return $this->morphTo('related_model');
    }

    /**
     * Scope for embeddings only.
     */
    public function scopeEmbeddings($query)
    {
        return $query->where('event_type', 'embedding');
    }

    /**
     * Scope for narratives only.
     */
    public function scopeNarratives($query)
    {
        return $query->where('event_type', 'narrative');
    }

    /**
     * Scope for groundedness evaluations only.
     */
    public function scopeGroundednessEvals($query)
    {
        return $query->where('event_type', 'groundedness_eval');
    }

    /**
     * Scope for successful operations only.
     */
    public function scopeSuccessful($query)
    {
        return $query->where('success', true);
    }

    /**
     * Scope for failed operations only.
     */
    public function scopeFailed($query)
    {
        return $query->where('success', false);
    }
}
