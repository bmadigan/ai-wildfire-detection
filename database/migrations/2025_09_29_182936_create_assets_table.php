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
        Schema::create('assets', function (Blueprint $table) {
            $table->id();

            // Asset identification
            $table->string('name')->comment('Asset name');

            // Geographic location
            $table->decimal('lat', 10, 7)->comment('Latitude');
            $table->decimal('lon', 10, 7)->comment('Longitude');
            $table->integer('radius_km_default')->comment('Default alert radius in kilometers');

            // Categorization
            $table->enum('category', ['park', 'substation', 'depot', 'other'])
                ->index()
                ->comment('Asset category for policy precedence');

            // Policy overrides
            $table->json('policy_json')->nullable()->comment('Threshold overrides specific to this asset');

            // Contact information
            $table->string('contact_email')->comment('Email address for alerts');

            // Status
            $table->boolean('active')->default(true)->index()->comment('Whether this asset should trigger alerts');

            // Timestamps
            $table->timestamps();

            // Composite index for geospatial queries
            $table->index(['lat', 'lon'], 'idx_asset_coordinates');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
