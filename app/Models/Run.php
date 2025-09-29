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
        'status',
        'started_at',
        'completed_at',
        'rows_processed',
        'rows_inserted',
        'rows_updated',
        'errors',
        'metrics_json',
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
            'metrics_json' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'rows_processed' => 'integer',
            'rows_inserted' => 'integer',
            'rows_updated' => 'integer',
            'errors' => 'integer',
        ];
    }
}
