<?php

namespace Pstoute\KeywordsDatabase\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pstoute\KeywordsDatabase\Models\Concerns\UsesSharedConnection;

/**
 * KeywordLocationMetrics Model
 *
 * Stores location-specific keyword metrics.
 *
 * @property int $id
 * @property int $keyword_id
 * @property int $location_id
 * @property int|null $avg_monthly_searches
 * @property array|null $monthly_searches
 * @property float|null $cpc_low
 * @property float|null $cpc_high
 * @property float|null $cpc_average
 * @property float|null $competition
 * @property string|null $competition_level
 * @property float|null $top_of_page_bid_low
 * @property float|null $top_of_page_bid_high
 * @property float|null $first_page_bid_low
 * @property float|null $first_page_bid_high
 * @property float|null $three_month_change
 * @property float|null $year_over_year_change
 * @property string|null $primary_intent
 * @property string $source
 * @property string $currency
 * @property \Carbon\Carbon|null $fetched_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class KeywordLocationMetrics extends Model
{
    use HasFactory, UsesSharedConnection;

    protected $table = 'keyword_location_metrics';

    protected $fillable = [
        'keyword_id',
        'location_id',
        'avg_monthly_searches',
        'monthly_searches',
        'cpc_low',
        'cpc_high',
        'cpc_average',
        'competition',
        'competition_level',
        'top_of_page_bid_low',
        'top_of_page_bid_high',
        'first_page_bid_low',
        'first_page_bid_high',
        'three_month_change',
        'year_over_year_change',
        'primary_intent',
        'source',
        'currency',
        'fetched_at',
    ];

    protected $casts = [
        'avg_monthly_searches' => 'integer',
        'monthly_searches' => 'array',
        'cpc_low' => 'decimal:4',
        'cpc_high' => 'decimal:4',
        'cpc_average' => 'decimal:4',
        'competition' => 'decimal:4',
        'top_of_page_bid_low' => 'decimal:4',
        'top_of_page_bid_high' => 'decimal:4',
        'first_page_bid_low' => 'decimal:4',
        'first_page_bid_high' => 'decimal:4',
        'three_month_change' => 'decimal:2',
        'year_over_year_change' => 'decimal:2',
        'fetched_at' => 'datetime',
    ];

    /**
     * Get the keyword.
     */
    public function keyword(): BelongsTo
    {
        return $this->belongsTo(SharedKeyword::class, 'keyword_id');
    }

    /**
     * Get the location.
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(SerpLocation::class, 'location_id');
    }

    /**
     * Find or create metrics for a keyword/location combination.
     */
    public static function findOrCreateForKeywordLocation(int $keywordId, int $locationId): self
    {
        return static::firstOrCreate(
            [
                'keyword_id' => $keywordId,
                'location_id' => $locationId,
            ],
            [
                'keyword_id' => $keywordId,
                'location_id' => $locationId,
            ]
        );
    }

    /**
     * Check if metrics are stale.
     */
    public function isStale(): bool
    {
        $freshnessDays = config('laravel-keywords-database.freshness.metrics_days', 7);

        if (!$this->fetched_at) {
            return true;
        }

        return $this->fetched_at->lt(now()->subDays($freshnessDays));
    }

    /**
     * Check if metrics need refresh.
     */
    public function needsRefresh(): bool
    {
        return $this->isStale() || $this->avg_monthly_searches === null;
    }

    /**
     * Get CPC range as formatted string.
     */
    public function getCpcRangeAttribute(): ?string
    {
        if ($this->cpc_low === null && $this->cpc_high === null) {
            return null;
        }

        $currency = $this->currency ?? 'USD';
        $symbol = $currency === 'USD' ? '$' : $currency . ' ';

        if ($this->cpc_low === $this->cpc_high) {
            return $symbol . number_format($this->cpc_low, 2);
        }

        return $symbol . number_format($this->cpc_low ?? 0, 2) . ' - ' . $symbol . number_format($this->cpc_high ?? 0, 2);
    }

    /**
     * Get competition badge/label.
     */
    public function getCompetitionBadgeAttribute(): string
    {
        return match ($this->competition_level) {
            'LOW' => 'Low',
            'MEDIUM' => 'Medium',
            'HIGH' => 'High',
            default => 'Unknown',
        };
    }

    /**
     * Get trend indicator.
     */
    public function getTrendIndicatorAttribute(): string
    {
        if ($this->three_month_change === null) {
            return 'stable';
        }

        if ($this->three_month_change > 10) {
            return 'up';
        }

        if ($this->three_month_change < -10) {
            return 'down';
        }

        return 'stable';
    }

    /**
     * Scope for stale metrics.
     */
    public function scopeStale(Builder $query): Builder
    {
        $freshnessDays = config('laravel-keywords-database.freshness.metrics_days', 7);

        return $query->where(function ($q) use ($freshnessDays) {
            $q->whereNull('fetched_at')
                ->orWhere('fetched_at', '<', now()->subDays($freshnessDays));
        });
    }

    /**
     * Scope for fresh metrics.
     */
    public function scopeFresh(Builder $query): Builder
    {
        $freshnessDays = config('laravel-keywords-database.freshness.metrics_days', 7);

        return $query->where('fetched_at', '>=', now()->subDays($freshnessDays));
    }

    /**
     * Scope by competition level.
     */
    public function scopeCompetitionLevel(Builder $query, string $level): Builder
    {
        return $query->where('competition_level', strtoupper($level));
    }

    /**
     * Scope by primary intent.
     */
    public function scopeIntent(Builder $query, string $intent): Builder
    {
        return $query->where('primary_intent', $intent);
    }
}
