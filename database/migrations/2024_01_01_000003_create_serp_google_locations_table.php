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
        Schema::connection($this->getConnection())->create('serp_google_locations', function (Blueprint $table) {
            $table->id();
            $table->string('location_id', 50); // DataForSEO/provider location code
            $table->unsignedBigInteger('criteria_id')->unique(); // Google Ads criteria ID
            $table->string('name', 255);
            $table->string('canonical_name', 500)->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('country_code', 5)->nullable();
            $table->string('target_type', 50)->default('Unknown'); // Country, State, City, etc.
            $table->string('status', 20)->default('Active');
            $table->timestamps();

            // Indexes
            $table->index('location_id');
            $table->index('country_code');
            $table->index('target_type');
            $table->index('parent_id');
            $table->index('name');
        });

        // Add self-referencing foreign key after table creation
        Schema::connection($this->getConnection())->table('serp_google_locations', function (Blueprint $table) {
            $table->foreign('parent_id')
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
        Schema::connection($this->getConnection())->table('serp_google_locations', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
        });

        Schema::connection($this->getConnection())->dropIfExists('serp_google_locations');
    }
};
