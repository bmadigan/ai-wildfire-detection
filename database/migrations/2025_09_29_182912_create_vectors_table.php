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
        Schema::create('vectors', function (Blueprint $table) {
            $table->id();

            // Foreign key to events_idx
            $table->unsignedBigInteger('source_event_id')->index();

            // Source text that was embedded
            $table->text('source_text')->comment('Original text that was embedded');

            // Vector embedding as binary blob for sqlite-vec
            $table->binary('embedding')->comment('Embedding vector as packed binary (sqlite-vec format)');

            // Metadata for filtering and context
            $table->json('meta_json')->comment('Metadata: instrument/satellite/version/buckets');

            // Indexing timestamp
            $table->timestamp('indexed_at')->comment('When this vector was created');

            // Foreign key constraint
            $table->foreign('source_event_id')
                ->references('id')
                ->on('events_idx')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vectors');
    }
};
