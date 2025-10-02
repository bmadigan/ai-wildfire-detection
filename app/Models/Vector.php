<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Vector Model
 *
 * Represents vector embeddings for RAG search over fire detection events.
 * Embeddings are stored as packed binary blobs compatible with sqlite-vec.
 */
class Vector extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'vectors';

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
        'source_event_id',
        'source_text',
        'embedding',
        'meta_json',
        'indexed_at',
    ];

    /**
     * Get the indexed event this vector belongs to.
     */
    public function eventIdx(): BelongsTo
    {
        return $this->belongsTo(EventIdx::class, 'source_event_id', 'id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meta_json' => 'array',
            'indexed_at' => 'datetime',
        ];
    }
}
