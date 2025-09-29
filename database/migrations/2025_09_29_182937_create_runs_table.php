<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('runs', function (Blueprint $table) {
            $table->id();

            // Command identification
            $table->enum('command', ['data:pull', 'data:normalize', 'data:index', 'alerts:run'])
                ->index()
                ->comment('Command that was executed');

            // Command parameters and state
            $table->json('params_json')->comment('Command parameters, per-file checkpoints, watermarks');

            // Execution timing
            $table->timestamp('started_at')->index()->comment('When the command started');
            $table->timestamp('finished_at')->nullable()->comment('When the command finished');

            // Processing metrics
            $table->json('row_counts_json')->comment('Counts: read/written/new/skipped/rejects');
            $table->json('error_json')->nullable()->comment('Error details if command failed');

            // Cost and performance metrics
            $table->decimal('cost_usd_est', 10, 4)->nullable()->comment('Estimated cost in USD for LLM calls');
            $table->integer('latency_ms_p50')->nullable()->comment('P50 latency in milliseconds');
            $table->integer('latency_ms_p95')->nullable()->comment('P95 latency in milliseconds');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('runs');
    }
};
