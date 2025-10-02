<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Asset Model
 *
 * Represents assets to monitor for wildfire proximity alerts (parks, substations, depots).
 * Each asset has a geographic location, monitoring radius, and optional policy overrides.
 */
class Asset extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'assets';

    /**
     * The primary key associated with the table.
     */
    protected $primaryKey = 'id';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'category',
        'lat',
        'lon',
        'radius_km_default',
        'contact_email',
        'policy_json',
        'active',
    ];

    /**
     * Get all alerts generated for this asset.
     */
    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class, 'asset_id', 'id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'policy_json' => 'array',
            'active' => 'boolean',
            'lat' => 'float',
            'lon' => 'float',
            'radius_km_default' => 'float',
        ];
    }
}
