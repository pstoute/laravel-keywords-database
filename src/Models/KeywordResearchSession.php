<?php

namespace Pstoute\KeywordsDatabase\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pstoute\KeywordsDatabase\Models\Concerns\UsesSharedConnection;

/**
 * KeywordResearchSession Model
 *
 * Tracks keyword research sessions.
 *
 * @property int $id
 * @property int $team_id
 * @property int|null $project_id
 * @property string $seed_keyword
 * @property int|null $seed_keyword_id
 * @property int $location_id
 * @property string $language_code
 * @property array $research_types
 * @property int $limit_per_type
 * @property bool $use_live_api
 * @property string $status
 * @property int $total_keywords_found
 * @property float|null $cost_estimate
 * @property float|null $actual_cost
 * @property string|null $error_message
 * @property \Carbon\Carbon|null $started_at
 * @property \Carbon\Carbon|null $completed_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class KeywordResearchSession extends Model
{
    use HasFactory, UsesSharedConnection;

    protected $table = 'keyword_research_sessions';

    protected $fillable = [
        'team_id',
        'project_id',
        'seed_keyword',
        'seed_keyword_id',
        'location_id',
        'language_code',
        'research_types',
        'limit_per_type',
        'use_live_api',
        'status',
        'total_keywords_found',
        'cost_estimate',
        'actual_cost',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'research_types' => 'array',
        'limit_per_type' => 'integer',
        'use_live_api' => 'boolean',
        'total_keywords_found' => 'integer',
        'cost_estimate' => 'decimal:4',
        'actual_cost' => 'decimal:4',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the seed keyword.
     */
    public function seedKeyword(): BelongsTo
    {
        return $this->belongsTo(SharedKeyword::class, 'seed_keyword_id');
    }

    /**
     * Get the location.
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(SerpLocation::class, 'location_id');
    }

    /**
     * Get the research results.
     */
    public function results(): HasMany
    {
        return $this->hasMany(KeywordResearchResult::class, 'session_id');
    }

    /**
     * Mark session as started.
     */
    public function markStarted(): self
    {
        $this->update([
            'status' => 'processing',
            'started_at' => now(),
        ]);

        return $this;
    }

    /**
     * Mark session as completed.
     */
    public function markCompleted(int $keywordsFound, ?float $actualCost = null): self
    {
        $this->update([
            'status' => 'completed',
            'total_keywords_found' => $keywordsFound,
            'actual_cost' => $actualCost,
            'completed_at' => now(),
        ]);

        return $this;
    }

    /**
     * Mark session as failed.
     */
    public function markFailed(string $errorMessage): self
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
            'completed_at' => now(),
        ]);

        return $this;
    }

    /**
     * Check if session is complete.
     */
    public function isComplete(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if session failed.
     */
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Check if session is in progress.
     */
    public function isInProgress(): bool
    {
        return in_array($this->status, ['pending', 'processing']);
    }

    /**
     * Check if session is fresh (results still valid).
     */
    public function isFresh(): bool
    {
        $freshnessDays = config('laravel-keywords-database.freshness.research_days', 7);

        return $this->status === 'completed' &&
            $this->completed_at &&
            $this->completed_at->gt(now()->subDays($freshnessDays));
    }

    /**
     * Scope for a specific team.
     */
    public function scopeForTeam(Builder $query, int $teamId): Builder
    {
        return $query->where('team_id', $teamId);
    }

    /**
     * Scope for completed sessions.
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for pending sessions.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereIn('status', ['pending', 'processing']);
    }

    /**
     * Scope for fresh sessions.
     */
    public function scopeFresh(Builder $query): Builder
    {
        $freshnessDays = config('laravel-keywords-database.freshness.research_days', 7);

        return $query->where('status', 'completed')
            ->where('completed_at', '>=', now()->subDays($freshnessDays));
    }
}
