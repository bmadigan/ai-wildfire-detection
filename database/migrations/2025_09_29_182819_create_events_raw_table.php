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
        Schema::create('events_raw', function (Blueprint $table) {
            $table->id();

            // Source identification and provenance
            $table->string('source_key')->unique()->comment('Hash of acq_date/time/lat/lon/satellite/instrument for deduplication');
            $table->string('filename')->index()->comment('Origin CSV filename');
            $table->integer('row_number')->comment('Row number in source file');

            // Event timestamp and location
            $table->timestamp('acq_timestamp')->index()->comment('Acquisition timestamp (UTC)');
            $table->decimal('lat', 10, 7)->comment('Latitude');
            $table->decimal('lon', 10, 7)->comment('Longitude');

            // Satellite and instrument metadata
            $table->string('satellite')->comment('Satellite name (e.g., NOAA-20)');
            $table->string('instrument')->comment('Instrument name (e.g., VIIRS)');
            $table->string('version')->comment('Data version');

            // Fire detection metrics
            $table->integer('confidence_num')->index()->comment('Normalized confidence 0-100');
            $table->float('frp')->index()->comment('Fire Radiative Power (MW)');
            $table->char('daynight', 1)->comment('D=Day or N=Night');

            // Miscellaneous passthrough data
            $table->json('misc_json')->nullable()->comment('Passthrough for unknown columns');

            // Ingestion tracking
            $table->timestamp('ingested_at')->comment('When this row was ingested');

            // Composite indexes for common queries
            $table->index(['acq_timestamp', 'confidence_num'], 'idx_timestamp_confidence');
            $table->index(['lat', 'lon'], 'idx_coordinates');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events_raw');
    }
};
