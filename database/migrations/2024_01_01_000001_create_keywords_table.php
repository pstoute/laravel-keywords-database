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
        Schema::connection($this->getConnection())->create('keywords', function (Blueprint $table) {
            $table->id();
            $table->string('keyword', 500);
            $table->string('source', 10)->default('us'); // Country code or source identifier

            // Search intent probabilities (0.0000 to 1.0000)
            $table->decimal('informational_probability', 5, 4)->nullable();
            $table->decimal('navigational_probability', 5, 4)->nullable();
            $table->decimal('commercial_probability', 5, 4)->nullable();
            $table->decimal('transactional_probability', 5, 4)->nullable();

            // SEO metrics (global/default values)
            $table->decimal('difficulty', 5, 2)->nullable();
            $table->decimal('cpc', 10, 2)->nullable();
            $table->decimal('competition', 5, 2)->nullable();

            // AI analysis
            $table->text('analysis')->nullable();
            $table->timestamp('analysis_generated_at')->nullable();

            $table->timestamps();

            // Indexes
            $table->unique(['keyword', 'source'], 'keywords_keyword_source_unique');
            $table->index('keyword');
            $table->index('source');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection($this->getConnection())->dropIfExists('keywords');
    }
};
