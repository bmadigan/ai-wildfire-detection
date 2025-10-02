<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * DemoClearCommand
 *
 * Clears all demo data from the system:
 * - Assets
 * - Events (raw and indexed)
 * - Vectors
 * - Alerts
 * - AI audit logs
 * - Queue jobs
 */
class DemoClearCommand extends Command
{
    protected $signature = 'demo:clear';

    protected $description = 'Clear all demo data (assets, events, alerts, vectors)';

    public function handle(): int
    {
        $this->info('Clearing demo data...');

        // Clear all demo data in reverse dependency order
        $tables = [
            'alerts',
            'vectors',
            'events_idx',
            'events_raw',
            'assets',
            'ai_audit_logs',
            'jobs',
            'failed_jobs',
        ];

        foreach ($tables as $table) {
            $count = DB::table($table)->count();
            DB::table($table)->truncate();
            $this->info("Cleared {$table}: {$count} records deleted");
        }

        $this->info('Demo data cleared successfully!');

        return Command::SUCCESS;
    }
}
