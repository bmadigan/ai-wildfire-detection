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
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();

            // Related entities
            $table->unsignedBigInteger('event_id')->index();
            $table->unsignedBigInteger('asset_id')->nullable()->index();

            // Alert classification
            $table->enum('severity', ['low', 'med', 'high'])
                ->index()
                ->comment('Alert severity: low/medium/high');
            $table->float('distance_km')->comment('Distance from asset to fire detection (km)');

            // Alert content
            $table->text('explanation_text')->comment('Alert narrative explanation');
            $table->json('citations_json')->comment('Array of citation objects referencing source events');
            $table->json('structured_json')->comment('Structured data: when/where/actions');
            $table->float('groundedness_score')->nullable()->comment('Groundedness validation score (0-1)');

            // Email delivery tracking
            $table->timestamp('sent_at')->nullable()->comment('When alert email was sent');
            $table->text('send_error')->nullable()->comment('Error message if email failed to send');

            // Processing metrics
            $table->integer('tokens_in')->default(0)->comment('Input tokens used');
            $table->integer('tokens_out')->default(0)->comment('Output tokens used');
            $table->integer('llm_latency_ms')->default(0)->comment('Processing latency in milliseconds');

            // Timestamp
            $table->timestamp('created_at')->useCurrent();

            // Foreign key constraints
            $table->foreign('event_id')
                ->references('id')
                ->on('events_idx')
                ->onDelete('cascade');

            $table->foreign('asset_id')
                ->references('id')
                ->on('assets')
                ->onDelete('set null');

            // Unique constraint for idempotency (one alert per event-asset pair)
            $table->unique(['event_id', 'asset_id'], 'idx_event_asset_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
