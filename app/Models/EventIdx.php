<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * EventIdx Model
 *
 * Represents normalized and indexed fire detection events with derived quality buckets,
 * geohash for spatial queries, and explanatory text for RAG embeddings.
 */
class EventIdx extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'events_idx';

    /**
     * The primary key associated with the table.
     */
    protected $primaryKey = 'id';

    /**
     * Indicates if the model should be timestamped.
     */
    public $timestamps = false;

    /**
     * Indicates if the IDs are auto-incrementing.
     */
    public $incrementing = false;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'id',
        'quality_bucket',
        'geohash5',
        'text_explainer',
        'distance_cache_json',
        'indexed_at',
    ];

    /**
     * Get the raw event this belongs to.
     */
    public function eventRaw(): BelongsTo
    {
        return $this->belongsTo(EventRaw::class, 'id', 'id');
    }

    /**
     * Get the vector embedding for this event.
     */
    public function vector(): HasOne
    {
        return $this->hasOne(Vector::class, 'source_event_id', 'id');
    }

    /**
     * Get all alerts generated for this event.
     */
    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class, 'event_id', 'id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'distance_cache_json' => 'array',
            'indexed_at' => 'datetime',
        ];
    }
}
