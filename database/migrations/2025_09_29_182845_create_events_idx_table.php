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
        Schema::create('events_idx', function (Blueprint $table) {
            // Primary key that also references events_raw.id
            $table->unsignedBigInteger('id')->primary();

            // Geospatial indexing
            $table->string('geohash5', 5)->index()->comment('5-character geohash for spatial queries');

            // Quality categorization
            $table->enum('quality_bucket', ['low', 'med', 'high'])
                ->index()
                ->comment('Quality bucket: low (<50), med (50-80), high (>80) confidence');

            // RAG text for embedding
            $table->text('text_explainer')->comment('Explanatory text for RAG: instrument/satellite/version/notes');

            // Optional distance caching
            $table->json('distance_cache_json')->nullable()->comment('Optional cached distances to assets');

            // Indexing timestamp
            $table->timestamp('indexed_at')->comment('When this event was normalized and indexed');

            // Foreign key constraint to events_raw
            $table->foreign('id')
                ->references('id')
                ->on('events_raw')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events_idx');
    }
};
