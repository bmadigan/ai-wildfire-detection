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
        Schema::create('ai_audit_logs', function (Blueprint $table) {
            $table->id();

            // Event classification
            $table->enum('event_type', ['embedding', 'narrative', 'groundedness_eval'])
                ->index()
                ->comment('Type of AI operation performed');

            // Model information
            $table->string('model_name')->comment('AI model used (e.g., amazon.titan-embed-text-v1)');
            $table->string('model_version')->nullable()->comment('Model version if applicable');

            // Prompts and responses
            $table->text('prompt_system')->nullable()->comment('System prompt sent to model');
            $table->text('prompt_user')->nullable()->comment('User prompt sent to model');
            $table->text('response_text')->nullable()->comment('Raw text response from model');
            $table->json('response_json')->nullable()->comment('Structured JSON response if applicable');

            // Token usage and costs
            $table->integer('tokens_input')->nullable()->comment('Input tokens consumed');
            $table->integer('tokens_output')->nullable()->comment('Output tokens generated');
            $table->integer('tokens_total')->nullable()->comment('Total tokens used');
            $table->decimal('cost_usd', 10, 6)->nullable()->comment('Estimated cost in USD');

            // Performance metrics
            $table->integer('latency_ms')->nullable()->comment('Time taken for AI call in milliseconds');

            // RAG and context
            $table->json('context_used')->nullable()->comment('Citations and RAG context provided');
            $table->decimal('groundedness_score', 5, 4)->nullable()->comment('Groundedness evaluation score (0-1)');

            // Success tracking
            $table->boolean('success')->default(true)->comment('Whether the AI call succeeded');
            $table->text('error_message')->nullable()->comment('Error message if call failed');

            // Polymorphic relationship to related models
            $table->string('related_model_type')->nullable()->comment('Type of related model (Alert, Vector, etc.)');
            $table->unsignedBigInteger('related_model_id')->nullable()->comment('ID of related model');
            $table->index(['related_model_type', 'related_model_id']);

            // Additional metadata
            $table->json('metadata_json')->nullable()->comment('Additional context and metadata');

            // Timestamps
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_audit_logs');
    }
};
