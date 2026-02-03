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
        Schema::connection($this->getConnection())->create('serp_google_languages', function (Blueprint $table) {
            $table->id();
            $table->string('language_code', 10)->unique();
            $table->string('language_name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Indexes
            $table->index('language_name');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection($this->getConnection())->dropIfExists('serp_google_languages');
    }
};
