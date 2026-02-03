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
        Schema::connection($this->getConnection())->create('keyword_research_results', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('session_id');
            $table->unsignedBigInteger('seed_keyword_id');
            $table->unsignedBigInteger('discovered_keyword_id');
            $table->unsignedBigInteger('location_id');
            $table->string('language_code', 10)->default('en');

            // Research metadata
            $table->string('research_type', 30); // 'suggestions', 'ideas', 'related', 'questions'
            $table->decimal('relevance_score', 5, 4)->nullable(); // 0.0000 to 1.0000

            // Keyword metrics
            $table->decimal('keyword_difficulty', 5, 2)->nullable(); // 0-100
            $table->integer('search_volume')->nullable();
            $table->decimal('cpc', 10, 4)->nullable();
            $table->decimal('competition', 5, 4)->nullable(); // 0.0000 to 1.0000
            $table->string('competition_level', 10)->nullable(); // LOW, MEDIUM, HIGH

            // Search intent
            $table->string('search_intent', 20)->nullable(); // informational, commercial, transactional, navigational

            // SERP features present for this keyword
            $table->json('serp_features')->nullable(); // Array of SERP feature types

            // Monthly search data (for trend analysis)
            $table->json('monthly_searches')->nullable();

            // Timestamps
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();

            // Unique constraint to prevent duplicates within same session
            $table->unique(
                ['session_id', 'discovered_keyword_id', 'research_type'],
                'research_result_unique'
            );

            // Indexes
            $table->index('session_id');
            $table->index('seed_keyword_id');
            $table->index('discovered_keyword_id');
            $table->index('location_id');
            $table->index('research_type');
            $table->index('fetched_at');
            $table->index('search_volume');
            $table->index('keyword_difficulty');
            $table->index('search_intent');

            // Foreign keys
            $table->foreign('session_id')
                ->references('id')
                ->on('keyword_research_sessions')
                ->onDelete('cascade');

            $table->foreign('seed_keyword_id')
                ->references('id')
                ->on('keywords')
                ->onDelete('cascade');

            $table->foreign('discovered_keyword_id')
                ->references('id')
                ->on('keywords')
                ->onDelete('cascade');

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
        Schema::connection($this->getConnection())->dropIfExists('keyword_research_results');
    }
};
