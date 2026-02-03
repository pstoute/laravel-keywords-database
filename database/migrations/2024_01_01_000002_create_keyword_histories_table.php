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
        Schema::connection($this->getConnection())->create('keyword_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('keyword_id');
            $table->string('month', 7); // Format: YYYY-MM

            // Historical metrics
            $table->unsignedInteger('search_volume')->nullable();
            $table->decimal('cpc', 10, 2)->nullable();
            $table->unsignedTinyInteger('difficulty')->nullable();
            $table->decimal('competition', 5, 4)->nullable();

            $table->timestamps();

            // Indexes
            $table->unique(['keyword_id', 'month'], 'keyword_histories_unique');
            $table->index('keyword_id');
            $table->index('month');

            // Foreign key
            $table->foreign('keyword_id')
                ->references('id')
                ->on('keywords')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection($this->getConnection())->dropIfExists('keyword_histories');
    }
};
