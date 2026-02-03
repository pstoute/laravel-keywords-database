<?php

namespace Pstoute\KeywordsDatabase\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Pstoute\KeywordsDatabase\Models\Concerns\UsesSharedConnection;

/**
 * SharedKeyword Model
 *
 * Represents a keyword in the centralized shared database.
 *
 * @property int $id
 * @property string $keyword
 * @property string $source
 * @property float|null $informational_probability
 * @property float|null $navigational_probability
 * @property float|null $commercial_probability
 * @property float|null $transactional_probability
 * @property float|null $difficulty
 * @property float|null $cpc
 * @property float|null $competition
 * @property string|null $analysis
 * @property \Carbon\Carbon|null $analysis_generated_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class SharedKeyword extends Model
{
    use HasFactory, UsesSharedConnection;

    protected $table = 'keywords';

    protected $fillable = [
        'keyword',
        'source',
        'informational_probability',
        'navigational_probability',
        'commercial_probability',
        'transactional_probability',
        'difficulty',
        'cpc',
        'competition',
        'analysis',
        'analysis_generated_at',
    ];

    protected $casts = [
        'informational_probability' => 'decimal:4',
        'navigational_probability' => 'decimal:4',
        'commercial_probability' => 'decimal:4',
        'transactional_probability' => 'decimal:4',
        'difficulty' => 'decimal:2',
        'cpc' => 'decimal:2',
        'competition' => 'decimal:2',
        'analysis_generated_at' => 'datetime',
    ];

    /**
     * Get the keyword histories.
     */
    public function histories(): HasMany
    {
        return $this->hasMany(KeywordHistory::class, 'keyword_id');
    }

    /**
     * Get the SERP results.
     */
    public function serpResults(): HasMany
    {
        return $this->hasMany(SerpResult::class, 'keyword_id');
    }

    /**
     * Get location-specific metrics.
     */
    public function locationMetrics(): HasMany
    {
        return $this->hasMany(KeywordLocationMetrics::class, 'keyword_id');
    }

    /**
     * Get research results where this keyword was discovered.
     */
    public function researchResults(): HasMany
    {
        return $this->hasMany(KeywordResearchResult::class, 'discovered_keyword_id');
    }

    /**
     * Get research results where this keyword was the seed.
     */
    public function seedResearchResults(): HasMany
    {
        return $this->hasMany(KeywordResearchResult::class, 'seed_keyword_id');
    }

    /**
     * Find or create a keyword.
     */
    public static function findOrCreateKeyword(string $keyword, string $source = 'us'): self
    {
        $normalizedKeyword = strtolower(trim($keyword));

        return static::firstOrCreate(
            [
                'keyword' => $normalizedKeyword,
                'source' => $source,
            ],
            [
                'keyword' => $normalizedKeyword,
                'source' => $source,
            ]
        );
    }

    /**
     * Find a keyword by text with caching.
     */
    public static function findByKeyword(string $keyword, string $source = 'us'): ?self
    {
        if (!config('laravel-keywords-database.cache.enabled', true)) {
            return static::where('keyword', strtolower(trim($keyword)))
                ->where('source', $source)
                ->first();
        }

        $cacheKey = config('laravel-keywords-database.cache.prefix', 'shared_keyword:') . md5($keyword . $source);
        $ttl = config('laravel-keywords-database.cache.ttl', 86400);

        return Cache::remember($cacheKey, $ttl, function () use ($keyword, $source) {
            return static::where('keyword', strtolower(trim($keyword)))
                ->where('source', $source)
                ->first();
        });
    }

    /**
     * Get metrics for a specific location.
     */
    public function getLocationMetrics(int $locationId): ?KeywordLocationMetrics
    {
        return $this->locationMetrics()->where('location_id', $locationId)->first();
    }

    /**
     * Alias for getLocationMetrics for backward compatibility.
     */
    public function metricsForLocation(int $locationId): ?KeywordLocationMetrics
    {
        return $this->getLocationMetrics($locationId);
    }

    /**
     * Get or create metrics for a specific location.
     */
    public function getOrCreateMetricsForLocation(int $locationId): KeywordLocationMetrics
    {
        return KeywordLocationMetrics::firstOrCreate(
            [
                'keyword_id' => $this->id,
                'location_id' => $locationId,
            ],
            [
                'keyword_id' => $this->id,
                'location_id' => $locationId,
            ]
        );
    }

    /**
     * Check if this keyword has metrics for a specific location.
     */
    public function hasMetricsForLocation(int $locationId): bool
    {
        return $this->locationMetrics()->where('location_id', $locationId)->exists();
    }

    /**
     * Check if metrics need refresh for a location.
     */
    public function needsMetricsRefreshForLocation(int $locationId): bool
    {
        $metrics = $this->metricsForLocation($locationId);

        if (!$metrics) {
            return true;
        }

        return $metrics->isStale();
    }

    /**
     * Calculate the dominant search intent.
     */
    public function getDominantIntent(): ?string
    {
        $intents = [
            'informational' => $this->informational_probability ?? 0,
            'navigational' => $this->navigational_probability ?? 0,
            'commercial' => $this->commercial_probability ?? 0,
            'transactional' => $this->transactional_probability ?? 0,
        ];

        $maxIntent = max($intents);

        if ($maxIntent == 0) {
            return null;
        }

        return array_search($maxIntent, $intents);
    }

    /**
     * Check if keyword has analysis.
     */
    public function hasAnalysis(): bool
    {
        return !empty($this->analysis);
    }

    /**
     * Check if analysis is stale.
     */
    public function isAnalysisStale(int $days = 30): bool
    {
        if (!$this->analysis_generated_at) {
            return true;
        }

        return $this->analysis_generated_at->lt(now()->subDays($days));
    }

    /**
     * Clear the cache for this keyword.
     */
    public function clearCache(): void
    {
        $cacheKey = config('laravel-keywords-database.cache.prefix', 'shared_keyword:') . md5($this->keyword . $this->source);
        Cache::forget($cacheKey);
    }

    /**
     * Scope for keywords with high search volume.
     */
    public function scopeHighVolume(Builder $query, int $minVolume = 1000): Builder
    {
        return $query->whereHas('locationMetrics', function ($q) use ($minVolume) {
            $q->where('avg_monthly_searches', '>=', $minVolume);
        });
    }

    /**
     * Scope for keywords with low difficulty.
     */
    public function scopeLowDifficulty(Builder $query, int $maxDifficulty = 30): Builder
    {
        return $query->where('difficulty', '<=', $maxDifficulty);
    }

    /**
     * Scope for quick win keywords (high volume, low difficulty).
     */
    public function scopeQuickWins(Builder $query, int $minVolume = 500, int $maxDifficulty = 30): Builder
    {
        return $query->lowDifficulty($maxDifficulty)->highVolume($minVolume);
    }

    /**
     * Scope for keywords by dominant intent.
     */
    public function scopeByIntent(Builder $query, string $intent): Builder
    {
        $column = $intent . '_probability';

        return $query->whereNotNull($column)
            ->where($column, '>', 0)
            ->orderByDesc($column);
    }

    /**
     * Scope for keywords needing analysis.
     */
    public function scopeNeedsAnalysis(Builder $query, int $staleDays = 30): Builder
    {
        return $query->where(function ($q) use ($staleDays) {
            $q->whereNull('analysis')
                ->orWhereNull('analysis_generated_at')
                ->orWhere('analysis_generated_at', '<', now()->subDays($staleDays));
        });
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::updated(function ($keyword) {
            $keyword->clearCache();
        });

        static::deleted(function ($keyword) {
            $keyword->clearCache();
        });
    }
}
