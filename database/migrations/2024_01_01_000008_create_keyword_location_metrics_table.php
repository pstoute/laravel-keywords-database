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
        Schema::connection($this->getConnection())->create('keyword_location_metrics', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('keyword_id');
            $table->unsignedBigInteger('location_id');

            // Search volume metrics
            $table->integer('avg_monthly_searches')->nullable();
            $table->json('monthly_searches')->nullable(); // Last 12 months breakdown

            // CPC metrics
            $table->decimal('cpc_low', 10, 4)->nullable();
            $table->decimal('cpc_high', 10, 4)->nullable();
            $table->decimal('cpc_average', 10, 4)->nullable();

            // Competition metrics
            $table->decimal('competition', 5, 4)->nullable(); // 0.0000 to 1.0000
            $table->string('competition_level', 10)->nullable(); // LOW, MEDIUM, HIGH

            // Bid estimates (from Google Ads)
            $table->decimal('top_of_page_bid_low', 10, 4)->nullable();
            $table->decimal('top_of_page_bid_high', 10, 4)->nullable();
            $table->decimal('first_page_bid_low', 10, 4)->nullable();
            $table->decimal('first_page_bid_high', 10, 4)->nullable();

            // Trend data
            $table->decimal('three_month_change', 6, 2)->nullable(); // Percentage change
            $table->decimal('year_over_year_change', 6, 2)->nullable();

            // Search intent
            $table->string('primary_intent', 20)->nullable(); // informational, navigational, commercial, transactional

            // Metadata
            $table->string('source', 30)->default('dataforseo'); // Data provider
            $table->string('currency', 3)->default('USD');
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();

            // Indexes
            $table->unique(['keyword_id', 'location_id'], 'keyword_location_unique');
            $table->index('keyword_id');
            $table->index('location_id');
            $table->index('fetched_at');
            $table->index('competition_level');
            $table->index('primary_intent');

            // Foreign keys
            $table->foreign('keyword_id')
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
        Schema::connection($this->getConnection())->dropIfExists('keyword_location_metrics');
    }
};
