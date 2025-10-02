<?php

namespace Database\Seeders;

use App\Models\EventIdx;
use App\Models\EventRaw;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Sample fire detections near California assets
        // Using realistic coordinates ~10-30km from assets to trigger alerts
        $events = [
            // Near Lake Tahoe (39.0968, -120.0324) - HIGH severity
            [
                'lat' => 39.12,
                'lon' => -120.05,
                'confidence' => 95,
                'frp' => 85.5,
                'daynight' => 'D',
                'explanation' => 'High-confidence wildfire detection near Lake Tahoe Recreation Area',
            ],
            // Near Yosemite (37.8651, -119.5383) - MEDIUM severity
            [
                'lat' => 37.90,
                'lon' => -119.52,
                'confidence' => 75,
                'frp' => 45.2,
                'daynight' => 'N',
                'explanation' => 'Moderate fire activity detected in Yosemite region',
            ],
            // Near Sequoia (36.4864, -118.5658) - HIGH severity
            [
                'lat' => 36.51,
                'lon' => -118.58,
                'confidence' => 88,
                'frp' => 120.3,
                'daynight' => 'D',
                'explanation' => 'Intense wildfire with high radiative power near Sequoia National Forest',
            ],
            // Near Joshua Tree (33.8734, -115.901) - LOW severity (outside threshold)
            [
                'lat' => 33.90,
                'lon' => -115.92,
                'confidence' => 65,
                'frp' => 8.5,
                'daynight' => 'D',
                'explanation' => 'Low-intensity fire detection in Joshua Tree area',
            ],
            // Near Mount Shasta (41.4099, -122.1949) - MEDIUM severity
            [
                'lat' => 41.43,
                'lon' => -122.18,
                'confidence' => 80,
                'frp' => 55.8,
                'daynight' => 'D',
                'explanation' => 'Wildfire detected near Mount Shasta Wilderness',
            ],
            // Near Cal Fire Depot Fresno (36.7378, -119.7871) - HIGH severity
            [
                'lat' => 36.76,
                'lon' => -119.80,
                'confidence' => 92,
                'frp' => 98.7,
                'daynight' => 'N',
                'explanation' => 'Major fire event detected near Fresno region',
            ],
        ];

        $baseTime = Carbon::now()->subHours(6); // Events from 6 hours ago

        foreach ($events as $index => $event) {
            $timestamp = $baseTime->copy()->addMinutes($index * 30);

            // Create EventRaw record
            $eventRaw = EventRaw::create([
                'source_key' => 'seed_'.md5($event['lat'].$event['lon'].$index),
                'filename' => 'sample_data.csv',
                'row_number' => $index + 1,
                'acq_timestamp' => $timestamp,
                'lat' => $event['lat'],
                'lon' => $event['lon'],
                'satellite' => $index % 2 === 0 ? 'Terra' : 'Aqua',
                'instrument' => 'MODIS',
                'version' => '6.1NRT',
                'confidence_num' => $event['confidence'],
                'frp' => $event['frp'],
                'daynight' => $event['daynight'],
                'misc_json' => json_encode([
                    'brightness' => 320.5 + rand(-20, 30),
                    'scan' => 0.8,
                    'track' => 0.7,
                    'acq_date' => $timestamp->toDateString(),
                    'acq_time' => $timestamp->format('Hi'),
                    'bright_t31' => 295.5,
                ]),
                'ingested_at' => now(),
            ]);

            // Determine quality bucket
            $qualityBucket = match (true) {
                $event['confidence'] >= 80 => 'high',
                $event['confidence'] >= 50 => 'med',
                default => 'low',
            };

            // Calculate geohash (5 chars for ~5km precision)
            $geohash = $this->calculateGeohash($event['lat'], $event['lon']);

            // Create EventIdx record
            EventIdx::create([
                'id' => $eventRaw->id,
                'quality_bucket' => $qualityBucket,
                'geohash5' => $geohash,
                'text_explainer' => $event['explanation'],
                'indexed_at' => $timestamp->addMinutes(5),
            ]);
        }

        $this->command->info('Created '.count($events).' sample fire detection events');
    }

    /**
     * Calculate simple geohash (5 chars for ~5km precision).
     */
    protected function calculateGeohash(float $lat, float $lon): string
    {
        // Simple geohash implementation for demo
        // In production, use a proper geohash library
        $latBin = str_pad(decbin((int) (($lat + 90) * 100)), 16, '0', STR_PAD_LEFT);
        $lonBin = str_pad(decbin((int) (($lon + 180) * 100)), 16, '0', STR_PAD_LEFT);

        $combined = '';
        for ($i = 0; $i < 16; $i++) {
            $combined .= $lonBin[$i].$latBin[$i];
        }

        $hash = base_convert(substr($combined, 0, 20), 2, 36);

        return substr(str_pad($hash, 5, '0', STR_PAD_LEFT), 0, 5);
    }
}
