<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * EventRaw Model
 *
 * Represents raw fire detection events ingested from NASA FIRMS CSV files.
 * Each row is uniquely identified by source_key (hash of acq_date/time/lat/lon/satellite/instrument).
 */
class EventRaw extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'events_raw';

    /**
     * Indicates if the model should be timestamped.
     */
    public $timestamps = false;

    /**
     * Get the indexed version of this event.
     */
    public function eventIdx(): HasOne
    {
        return $this->hasOne(EventIdx::class, 'id', 'id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'misc_json' => 'array',
            'acq_timestamp' => 'datetime',
            'ingested_at' => 'datetime',
            'lat' => 'float',
            'lon' => 'float',
            'frp' => 'float',
            'confidence_num' => 'integer',
        ];
    }
}
