<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Asset;
use Illuminate\Database\Seeder;

/**
 * CanadianAssetSeeder
 *
 * Seeds assets in Canadian fire hotspot regions based on NASA FIRMS data analysis.
 * These assets are strategically placed to catch real fire events from May-June 2025.
 */
class CanadianAssetSeeder extends Seeder
{
    public function run(): void
    {
        $assets = [
            [
                'name' => 'Saskatchewan Provincial Park - Meadow Lake',
                'lat' => 54.5,
                'lon' => -105.0,
                'radius_km_default' => 75,
                'category' => 'park',
                'contact_email' => 'alerts@saskparks.ca',
                'active' => true,
            ],
            [
                'name' => 'Churchill River Hydro Station',
                'lat' => 55.2,
                'lon' => -102.5,
                'radius_km_default' => 60,
                'category' => 'substation',
                'contact_email' => 'operations@saskpower.ca',
                'active' => true,
            ],
            [
                'name' => 'Northern Forest Research Station',
                'lat' => 55.5,
                'lon' => -106.0,
                'radius_km_default' => 70,
                'category' => 'depot',
                'contact_email' => 'research@nrcan.gc.ca',
                'active' => true,
            ],
            [
                'name' => 'Wood Buffalo National Park',
                'lat' => 57.5,
                'lon' => -114.0,
                'radius_km_default' => 80,
                'category' => 'park',
                'contact_email' => 'alerts@pc.gc.ca',
                'active' => true,
            ],
            [
                'name' => 'Yukon Territory Fire Management Centre',
                'lat' => 60.0,
                'lon' => -122.5,
                'radius_km_default' => 65,
                'category' => 'depot',
                'contact_email' => 'wildfire@yukon.ca',
                'active' => true,
            ],
        ];

        foreach ($assets as $assetData) {
            Asset::create($assetData);
        }

        $this->command->info('Created '.count($assets).' Canadian assets in fire hotspot regions');
    }
}
