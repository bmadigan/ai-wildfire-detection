<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Asset;
use Illuminate\Database\Seeder;

class AssetSeeder extends Seeder
{
    public function run(): void
    {
        $assets = [
            [
                'name' => 'Yosemite National Park',
                'lat' => 37.8651,
                'lon' => -119.5383,
                'radius_km_default' => 50,
                'category' => 'park',
                'contact_email' => 'alerts@yosemite.gov',
                'active' => true,
            ],
            [
                'name' => 'PG&E Substation Alpha',
                'lat' => 37.7749,
                'lon' => -122.4194,
                'radius_km_default' => 25,
                'category' => 'substation',
                'contact_email' => 'ops@pge.com',
                'active' => true,
            ],
            [
                'name' => 'Cal Fire Depot - Fresno',
                'lat' => 36.7378,
                'lon' => -119.7871,
                'radius_km_default' => 30,
                'category' => 'depot',
                'contact_email' => 'dispatch@calfire.gov',
                'active' => true,
            ],
            [
                'name' => 'Lake Tahoe Recreation Area',
                'lat' => 39.0968,
                'lon' => -120.0324,
                'radius_km_default' => 40,
                'category' => 'park',
                'contact_email' => 'ranger@laketahoe.gov',
                'active' => true,
            ],
            [
                'name' => 'Sequoia National Forest',
                'lat' => 36.4864,
                'lon' => -118.5658,
                'radius_km_default' => 45,
                'category' => 'park',
                'contact_email' => 'alerts@sequoia.gov',
                'active' => true,
            ],
            [
                'name' => 'Mount Shasta Wilderness',
                'lat' => 41.4099,
                'lon' => -122.1949,
                'radius_km_default' => 35,
                'category' => 'park',
                'contact_email' => 'info@mtshasta.gov',
                'active' => true,
            ],
            [
                'name' => 'SCE Power Station - Big Creek',
                'lat' => 37.1841,
                'lon' => -119.2943,
                'radius_km_default' => 20,
                'category' => 'substation',
                'contact_email' => 'operations@sce.com',
                'active' => true,
            ],
            [
                'name' => 'Joshua Tree National Park',
                'lat' => 33.8734,
                'lon' => -115.9010,
                'radius_km_default' => 55,
                'category' => 'park',
                'contact_email' => 'ranger@joshuatree.gov',
                'active' => true,
            ],
        ];

        foreach ($assets as $assetData) {
            Asset::create($assetData);
        }
    }
}
