<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Events\CsvFileIngested;
use App\Models\Asset;
use App\Models\EventRaw;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * DemoSeeder
 *
 * Seeds California assets and synthetic fire events for demo purposes.
 * Creates 8 assets and 10 fires positioned to trigger alerts with various severities.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Seeding California assets...');

        // Seed 8 California assets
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

        $this->command->info('Created '.count($assets).' California assets');

        $this->command->info('Seeding synthetic fire events...');

        // Create synthetic fire events near assets across multiple days
        // Mix of severities: critical (within 10km), high (10-20km), medium (20-35km)
        // Different dates to show historical patterns

        $fires = [
            // DAY 1 (3 days ago) - CRITICAL: Very close to Yosemite (8km)
            [
                'lat' => 37.9351,
                'lon' => -119.5383,
                'confidence_num' => 95,
                'frp' => 45.8,
                'daynight' => 'D',
                'time_offset' => Carbon::now()->subDays(3)->setHour(14)->setMinute(30),
            ],
            // DAY 2 (2 days ago) - HIGH: Close to PG&E Substation (15km)
            [
                'lat' => 37.9049,
                'lon' => -122.4194,
                'confidence_num' => 88,
                'frp' => 32.4,
                'daynight' => 'D',
                'time_offset' => Carbon::now()->subDays(2)->setHour(10)->setMinute(15),
            ],
            // DAY 2 (2 days ago afternoon) - MEDIUM: Moderate distance from Cal Fire Depot (25km)
            [
                'lat' => 36.9628,
                'lon' => -119.7871,
                'confidence_num' => 82,
                'frp' => 28.6,
                'daynight' => 'D',
                'time_offset' => Carbon::now()->subDays(2)->setHour(16)->setMinute(45),
            ],
            // DAY 1 (Yesterday morning) - CRITICAL: Very close to Lake Tahoe (6km)
            [
                'lat' => 39.1508,
                'lon' => -120.0324,
                'confidence_num' => 98,
                'frp' => 52.3,
                'daynight' => 'D',
                'time_offset' => Carbon::now()->subDay()->setHour(8)->setMinute(20),
            ],
            // DAY 1 (Yesterday afternoon) - HIGH: Close to Sequoia (18km)
            [
                'lat' => 36.6484,
                'lon' => -118.5658,
                'confidence_num' => 91,
                'frp' => 38.5,
                'daynight' => 'D',
                'time_offset' => Carbon::now()->subDay()->setHour(15)->setMinute(30),
            ],
            // TODAY (6 hours ago) - MEDIUM: Moderate distance from Mount Shasta (28km)
            [
                'lat' => 41.6619,
                'lon' => -122.1949,
                'confidence_num' => 79,
                'frp' => 24.1,
                'daynight' => 'D',
                'time_offset' => Carbon::now()->subHours(6),
            ],
            // TODAY (4 hours ago) - CRITICAL: Very close to SCE Power Station (5km)
            [
                'lat' => 37.2291,
                'lon' => -119.2943,
                'confidence_num' => 96,
                'frp' => 48.2,
                'daynight' => 'D',
                'time_offset' => Carbon::now()->subHours(4),
            ],
            // TODAY (2 hours ago) - HIGH: Close to Joshua Tree (22km)
            [
                'lat' => 34.0714,
                'lon' => -115.9010,
                'confidence_num' => 85,
                'frp' => 30.7,
                'daynight' => 'D',
                'time_offset' => Carbon::now()->subHours(2),
            ],
            // DAY 4 (4 days ago) - LOW: Edge case - low confidence, should not generate alert
            [
                'lat' => 37.8651,
                'lon' => -119.6383,
                'confidence_num' => 45,
                'frp' => 8.3,
                'daynight' => 'N',
                'time_offset' => Carbon::now()->subDays(4)->setHour(22)->setMinute(10),
            ],
            // DAY 3 (3 days ago evening) - MEDIUM: Moderate fire for testing
            [
                'lat' => 36.8378,
                'lon' => -119.8871,
                'confidence_num' => 80,
                'frp' => 26.8,
                'daynight' => 'D',
                'time_offset' => Carbon::now()->subDays(3)->setHour(18)->setMinute(0),
            ],
        ];

        foreach ($fires as $index => $fire) {
            $timestamp = $fire['time_offset'];

            EventRaw::create([
                'source_key' => 'demo_'.md5($fire['lat'].$fire['lon'].$index),
                'filename' => 'demo-synthetic.csv',
                'row_number' => $index + 1,
                'acq_timestamp' => $timestamp,
                'lat' => $fire['lat'],
                'lon' => $fire['lon'],
                'satellite' => $index % 2 === 0 ? 'NOAA-20' : 'NOAA-21',
                'instrument' => 'VIIRS',
                'version' => '2.0NRT',
                'confidence_num' => $fire['confidence_num'],
                'frp' => $fire['frp'],
                'daynight' => $fire['daynight'],
                'misc_json' => json_encode([
                    'brightness' => 320.5 + rand(-20, 30),
                    'scan' => 1.0,
                    'track' => 1.0,
                    'bright_t31' => 295.5 + rand(-5, 10),
                ]),
                'ingested_at' => now(),
            ]);
        }

        $this->command->info('Created '.count($fires).' synthetic fire events');

        // Trigger the pipeline
        $this->command->info('Triggering event pipeline...');

        // Create a run record for this demo (using data:pull command type)
        $run = \App\Models\Run::create([
            'command' => 'data:pull',
            'params_json' => json_encode(['demo' => true]),
            'started_at' => now(),
            'row_counts_json' => json_encode(['events_raw' => count($fires)]),
        ]);

        CsvFileIngested::dispatch('demo-synthetic.csv', count($fires), $run->id);

        $this->command->info('Demo data seeded successfully!');
        $this->command->info('Queue worker will process events and generate alerts.');
    }
}
