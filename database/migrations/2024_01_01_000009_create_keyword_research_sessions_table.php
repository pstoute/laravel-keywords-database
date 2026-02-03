<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Get the database connection for this migration.
     */
    public function getConnection(): ?string
    {
        return config('laravel-keywords-database.connection', 'keywords_database');
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::connection($this->getConnection())->create('keyword_research_sessions', function (Blueprint $table) {
            $table->id();

            // External references (to consuming application's database)
            $table->unsignedBigInteger('team_id'); // Reference to local DB team
            $table->unsignedBigInteger('project_id')->nullable(); // Optional project scope

            // Seed keyword info
            $table->string('seed_keyword', 500);
            $table->unsignedBigInteger('seed_keyword_id')->nullable();
            $table->unsignedBigInteger('location_id');
            $table->string('language_code', 10)->default('en');

            // Session configuration
            $table->json('research_types'); // ['suggestions', 'ideas', 'related', 'questions']
            $table->integer('limit_per_type')->default(50);
            $table->boolean('use_live_api')->default(false);

            // Status tracking
            $table->string('status', 20)->default('pending'); // pending, processing, completed, failed
            $table->integer('total_keywords_found')->default(0);
            $table->decimal('cost_estimate', 10, 4)->nullable();
            $table->decimal('actual_cost', 10, 4)->nullable();

            // Error handling
            $table->text('error_message')->nullable();

            // Timestamps
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('team_id');
            $table->index('project_id');
            $table->index('status');
            $table->index('seed_keyword');
            $table->index(['location_id', 'seed_keyword']);
            $table->index('created_at');

            // Foreign keys
            $table->foreign('seed_keyword_id')
                ->references('id')
                ->on('keywords')
                ->onDelete('set null');

            $table->foreign('location_id')
                ->references('id')
                ->on('serp_google_locations')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection($this->getConnection())->dropIfExists('keyword_research_sessions');
    }
};
