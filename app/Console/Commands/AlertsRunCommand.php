<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Alerts\GenerateAlert;
use App\Actions\Alerts\SendAlertEmail;
use App\Actions\Assets\ComputeNearestAssets;
use App\Actions\Events\SelectNewQualifyingEvents;
use App\Models\Run;
use Illuminate\Console\Command;

/**
 * AlertsRunCommand
 *
 * Generates and sends wildfire alert notifications for qualifying events.
 */
class AlertsRunCommand extends Command
{
    protected $signature = 'alerts:run
                          {--confidence= : Minimum confidence threshold (default from config)}
                          {--frp= : Minimum FRP threshold (default from config)}
                          {--daynight= : Day/night filter (D or N, default both)}
                          {--send : Send alert emails immediately}
                          {--dry-run : Run without creating alerts or sending emails}';

    protected $description = 'Generate alerts for qualifying fire detection events near monitored assets';

    public function __construct(
        protected SelectNewQualifyingEvents $selectEvents,
        protected ComputeNearestAssets $computeAssets,
        protected GenerateAlert $generateAlert,
        protected SendAlertEmail $sendEmail
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $startTime = now();

        // Build thresholds from options or config
        $thresholds = [
            'confidence' => $this->option('confidence') ? (int) $this->option('confidence') : config('wildfire.thresholds.confidence_min'),
            'frp' => $this->option('frp') ? (float) $this->option('frp') : config('wildfire.thresholds.frp_min'),
            'daynight' => $this->option('daynight') ?? config('wildfire.thresholds.day_night'),
        ];

        $shouldSend = $this->option('send');
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No alerts will be created or sent');
        }

        $this->info('Starting alert generation...');
        $this->info('Thresholds: '.json_encode($thresholds));

        // Create run record
        $run = $this->createRunRecord($thresholds, $dryRun);

        try {
            // 1. Get last run watermark
            $lastRun = Run::where('command', 'alerts:run')
                ->whereNotNull('finished_at')
                ->where('error_json', null)
                ->where('id', '!=', $run->id)
                ->orderBy('finished_at', 'desc')
                ->first();

            $since = $lastRun?->finished_at;

            if ($since) {
                $this->info("Processing events since last run: {$since}");
            } else {
                $this->info('No previous run found - processing all events');
            }

            // 2. Select qualifying events
            $this->info('Selecting qualifying events...');
            $events = $this->selectEvents->run($thresholds, $since);

            $this->info("Found {$events->count()} qualifying events");

            $alertsGenerated = 0;
            $alertsSent = 0;
            $errors = 0;

            // 3. Process each event
            foreach ($events as $event) {
                $this->line("Processing event {$event->id}...");

                // Find nearest assets
                $nearestAssets = $this->computeAssets->run($event);

                if ($nearestAssets->isEmpty()) {
                    $this->line('  No assets within alert radius');

                    continue;
                }

                $this->line("  Found {$nearestAssets->count()} nearby assets");

                // Generate alert for each asset
                foreach ($nearestAssets as $item) {
                    $asset = $item['asset'];
                    $distanceKm = $item['distance_km'];

                    try {
                        if ($dryRun) {
                            $this->line("  [DRY RUN] Would generate alert for {$asset->name} ({$distanceKm} km)");

                            continue;
                        }

                        // Generate alert
                        $alert = $this->generateAlert->run($event, $asset);

                        if ($alert) {
                            $alertsGenerated++;
                            $this->info("  ✓ Alert generated for {$asset->name} (severity: {$alert->severity})");

                            // Send email if requested
                            if ($shouldSend) {
                                try {
                                    $this->sendEmail->run($alert);
                                    $alertsSent++;
                                    $this->info("    ✓ Email sent to {$asset->contact_email}");
                                } catch (\Exception $e) {
                                    $this->error("    ✗ Failed to send email: {$e->getMessage()}");
                                    $errors++;
                                }
                            }
                        } else {
                            $this->line('  ⊗ Alert generation skipped (failed groundedness check or duplicate)');
                        }
                    } catch (\Exception $e) {
                        $this->error("  ✗ Failed to generate alert: {$e->getMessage()}");
                        $errors++;
                    }
                }
            }

            // 4. Update run record
            $run->update([
                'finished_at' => now(),
                'row_counts_json' => [
                    'events_processed' => $events->count(),
                    'alerts_generated' => $alertsGenerated,
                    'alerts_sent' => $alertsSent,
                    'errors' => $errors,
                ],
            ]);

            // Summary
            $this->newLine();
            $this->info('Alert generation completed!');
            $this->table(
                ['Metric', 'Count'],
                [
                    ['Events processed', $events->count()],
                    ['Alerts generated', $alertsGenerated],
                    ['Alerts sent', $alertsSent],
                    ['Errors', $errors],
                    ['Duration', now()->diffInSeconds($startTime).' seconds'],
                ]
            );

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Alert generation failed: '.$e->getMessage());

            $run->update([
                'finished_at' => now(),
                'error_json' => [
                    'message' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ],
                'row_counts_json' => [
                    'events_processed' => 0,
                    'alerts_generated' => 0,
                    'alerts_sent' => 0,
                    'errors' => 1,
                ],
            ]);

            return Command::FAILURE;
        }
    }

    /**
     * Create run record for tracking.
     */
    protected function createRunRecord(array $thresholds, bool $dryRun): Run
    {
        return Run::create([
            'command' => 'alerts:run',
            'params_json' => array_merge($thresholds, [
                'send' => $this->option('send'),
                'dry_run' => $dryRun,
            ]),
            'started_at' => now(),
            'row_counts_json' => [
                'events_processed' => 0,
                'alerts_generated' => 0,
                'alerts_sent' => 0,
                'errors' => 0,
            ],
        ]);
    }
}
