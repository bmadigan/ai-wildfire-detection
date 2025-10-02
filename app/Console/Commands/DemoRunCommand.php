<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * DemoRunCommand
 *
 * Runs the complete demo flow:
 * 1. Clears existing demo data
 * 2. Seeds California assets and synthetic fires
 * 3. Triggers the event pipeline
 * 4. Returns status with instructions
 */
class DemoRunCommand extends Command
{
    protected $signature = 'demo:run';

    protected $description = 'Run complete demo (clear + seed + trigger pipeline)';

    public function handle(): int
    {
        $this->info('Starting demo...');
        $this->newLine();

        // Step 1: Clear existing data
        $this->info('Step 1: Clearing existing data...');
        $this->call('demo:clear');
        $this->newLine();

        // Step 2: Seed demo data
        $this->info('Step 2: Seeding demo data...');
        $this->call('db:seed', ['--class' => 'DemoSeeder']);
        $this->newLine();

        // Step 3: Instructions
        $this->info('Demo started successfully!');
        $this->newLine();
        $this->info('The event pipeline is now processing:');
        $this->info('  1. Normalizing events (synchronous)');
        $this->info('  2. Generating vector embeddings (queued)');
        $this->info('  3. Generating alerts (queued)');
        $this->newLine();
        $this->info('View dashboard at: http://127.0.0.1:8000/dashboard');
        $this->info('Monitor queue logs: tail -f storage/logs/queue.log');
        $this->newLine();

        return Command::SUCCESS;
    }
}
