<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alert Model
 *
 * Represents generated wildfire alerts with template-based narratives.
 * Each alert links an event to an asset with severity assessment and grounded citations.
 */
class Alert extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'alerts';

    /**
     * The primary key associated with the table.
     */
    protected $primaryKey = 'id';

    /**
     * Indicates if the model should be timestamped.
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'event_id',
        'asset_id',
        'distance_km',
        'severity',
        'explanation_text',
        'citations_json',
        'structured_json',
        'groundedness_score',
        'sent_at',
        'send_error',
        'tokens_in',
        'tokens_out',
        'llm_latency_ms',
    ];

    /**
     * Get the event this alert is about.
     */
    public function eventIdx(): BelongsTo
    {
        return $this->belongsTo(EventIdx::class, 'event_id', 'id');
    }

    /**
     * Get the asset this alert is for.
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id', 'id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'citations_json' => 'array',
            'structured_json' => 'array',
            'groundedness_score' => 'decimal:3',
            'sent_at' => 'datetime',
            'created_at' => 'datetime',
            'tokens_in' => 'integer',
            'tokens_out' => 'integer',
            'llm_latency_ms' => 'integer',
        ];
    }
}
