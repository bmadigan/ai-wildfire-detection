<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Run Model
 *
 * Represents command execution tracking with checkpoints, metrics, and cost analysis.
 * Used for monitoring data:pull, data:normalize, data:index, and alerts:run commands.
 */
class Run extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'runs';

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
        'command',
        'params_json',
        'started_at',
        'finished_at',
        'row_counts_json',
        'error_json',
        'cost_usd_est',
        'latency_ms_p50',
        'latency_ms_p95',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'params_json' => 'array',
            'row_counts_json' => 'array',
            'error_json' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'cost_usd_est' => 'decimal:4',
            'latency_ms_p50' => 'integer',
            'latency_ms_p95' => 'integer',
        ];
    }
}
