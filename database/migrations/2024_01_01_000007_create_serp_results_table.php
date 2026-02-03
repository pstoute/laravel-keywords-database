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
        Schema::connection($this->getConnection())->create('serp_results', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('keyword_id');
            $table->unsignedBigInteger('country_id')->nullable();
            $table->unsignedBigInteger('domain_id')->nullable();
            $table->unsignedBigInteger('language_id')->nullable();
            $table->unsignedBigInteger('location_id')->nullable();

            // Search parameters
            $table->string('device', 20)->default('desktop'); // desktop, mobile, tablet

            // Results data (JSON array of SERP listings)
            $table->json('results')->nullable();

            // Task tracking
            $table->string('status', 20)->default('pending'); // pending, completed, failed, expired
            $table->string('dataforseo_task_id', 100)->nullable();

            // Timestamps
            $table->timestamp('searched_at')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('keyword_id');
            $table->index('country_id');
            $table->index('location_id');
            $table->index('device');
            $table->index('status');
            $table->index('dataforseo_task_id');
            $table->index('searched_at');
            $table->index(['keyword_id', 'location_id', 'device'], 'serp_lookup_index');

            // Foreign keys
            $table->foreign('keyword_id')
                ->references('id')
                ->on('keywords')
                ->onDelete('cascade');

            $table->foreign('country_id')
                ->references('id')
                ->on('serp_google_countries')
                ->onDelete('set null');

            $table->foreign('domain_id')
                ->references('id')
                ->on('serp_google_domains')
                ->onDelete('set null');

            $table->foreign('language_id')
                ->references('id')
                ->on('serp_google_languages')
                ->onDelete('set null');

            $table->foreign('location_id')
                ->references('id')
                ->on('serp_google_locations')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection($this->getConnection())->dropIfExists('serp_results');
    }
};
