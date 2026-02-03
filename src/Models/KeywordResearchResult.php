<?php

namespace Pstoute\KeywordsDatabase\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pstoute\KeywordsDatabase\Models\Concerns\UsesSharedConnection;

/**
 * KeywordResearchResult Model
 *
 * Stores keyword research results.
 *
 * @property int $id
 * @property int $session_id
 * @property int $seed_keyword_id
 * @property int $discovered_keyword_id
 * @property int $location_id
 * @property string $language_code
 * @property string $research_type
 * @property float|null $relevance_score
 * @property float|null $keyword_difficulty
 * @property int|null $search_volume
 * @property float|null $cpc
 * @property float|null $competition
 * @property string|null $competition_level
 * @property string|null $search_intent
 * @property array|null $serp_features
 * @property array|null $monthly_searches
 * @property \Carbon\Carbon|null $fetched_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class KeywordResearchResult extends Model
{
    use HasFactory, UsesSharedConnection;

    protected $table = 'keyword_research_results';

    protected $fillable = [
        'session_id',
        'seed_keyword_id',
        'discovered_keyword_id',
        'location_id',
        'language_code',
        'research_type',
        'relevance_score',
        'keyword_difficulty',
        'search_volume',
        'cpc',
        'competition',
        'competition_level',
        'search_intent',
        'serp_features',
        'monthly_searches',
        'fetched_at',
    ];

    protected $casts = [
        'relevance_score' => 'decimal:4',
        'keyword_difficulty' => 'decimal:2',
        'search_volume' => 'integer',
        'cpc' => 'decimal:4',
        'competition' => 'decimal:4',
        'serp_features' => 'array',
        'monthly_searches' => 'array',
        'fetched_at' => 'datetime',
    ];

    /**
     * Get the research session.
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(KeywordResearchSession::class, 'session_id');
    }

    /**
     * Get the seed keyword.
     */
    public function seedKeyword(): BelongsTo
    {
        return $this->belongsTo(SharedKeyword::class, 'seed_keyword_id');
    }

    /**
     * Get the discovered keyword.
     */
    public function discoveredKeyword(): BelongsTo
    {
        return $this->belongsTo(SharedKeyword::class, 'discovered_keyword_id');
    }

    /**
     * Get the location.
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(SerpLocation::class, 'location_id');
    }

    /**
     * Get difficulty label.
     */
    public function getDifficultyLabelAttribute(): string
    {
        if ($this->keyword_difficulty === null) {
            return 'Unknown';
        }

        return match (true) {
            $this->keyword_difficulty <= 14 => 'Very Easy',
            $this->keyword_difficulty <= 29 => 'Easy',
            $this->keyword_difficulty <= 49 => 'Moderate',
            $this->keyword_difficulty <= 69 => 'Hard',
            $this->keyword_difficulty <= 84 => 'Very Hard',
            default => 'Extremely Hard',
        };
    }

    /**
     * Get difficulty color class for UI.
     */
    public function getDifficultyColorAttribute(): string
    {
        if ($this->keyword_difficulty === null) {
            return 'gray';
        }

        return match (true) {
            $this->keyword_difficulty <= 14 => 'green',
            $this->keyword_difficulty <= 29 => 'lime',
            $this->keyword_difficulty <= 49 => 'yellow',
            $this->keyword_difficulty <= 69 => 'orange',
            $this->keyword_difficulty <= 84 => 'red',
            default => 'red',
        };
    }

    /**
     * Get formatted search volume.
     */
    public function getFormattedVolumeAttribute(): string
    {
        if ($this->search_volume === null) {
            return '-';
        }

        if ($this->search_volume >= 1000000) {
            return number_format($this->search_volume / 1000000, 1) . 'M';
        }

        if ($this->search_volume >= 1000) {
            return number_format($this->search_volume / 1000, 1) . 'K';
        }

        return number_format($this->search_volume);
    }

    /**
     * Get formatted CPC.
     */
    public function getFormattedCpcAttribute(): string
    {
        if ($this->cpc === null) {
            return '-';
        }

        return '$' . number_format($this->cpc, 2);
    }

    /**
     * Get search intent label.
     */
    public function getIntentLabelAttribute(): string
    {
        return match ($this->search_intent) {
            'informational' => 'Informational',
            'commercial' => 'Commercial',
            'transactional' => 'Transactional',
            'navigational' => 'Navigational',
            default => '-',
        };
    }

    /**
     * Get search intent color for UI badges.
     */
    public function getIntentColorAttribute(): string
    {
        return match ($this->search_intent) {
            'informational' => 'blue',
            'commercial' => 'purple',
            'transactional' => 'green',
            'navigational' => 'gray',
            default => 'gray',
        };
    }

    /**
     * Get formatted SERP features as readable list.
     */
    public function getFormattedSerpFeaturesAttribute(): array
    {
        if (empty($this->serp_features)) {
            return [];
        }

        $featureLabels = [
            'featured_snippet' => 'Featured Snippet',
            'local_pack' => 'Local Pack',
            'knowledge_graph' => 'Knowledge Graph',
            'video' => 'Video',
            'images' => 'Images',
            'news' => 'News',
            'shopping' => 'Shopping',
            'people_also_ask' => 'People Also Ask',
            'related_searches' => 'Related Searches',
            'reviews' => 'Reviews',
            'sitelinks' => 'Sitelinks',
            'top_stories' => 'Top Stories',
        ];

        return array_map(
            fn($feature) => $featureLabels[$feature] ?? ucwords(str_replace('_', ' ', $feature)),
            $this->serp_features
        );
    }

    /**
     * Check if has high-value SERP features.
     */
    public function getHasOpportunityFeaturesAttribute(): bool
    {
        $opportunityFeatures = ['featured_snippet', 'people_also_ask', 'answer_box'];

        return !empty(array_intersect($this->serp_features ?? [], $opportunityFeatures));
    }

    /**
     * Scope for a specific session.
     */
    public function scopeForSession(Builder $query, int $sessionId): Builder
    {
        return $query->where('session_id', $sessionId);
    }

    /**
     * Scope for a specific seed keyword.
     */
    public function scopeForSeed(Builder $query, int $seedKeywordId): Builder
    {
        return $query->where('seed_keyword_id', $seedKeywordId);
    }

    /**
     * Scope for a specific research type.
     */
    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('research_type', $type);
    }

    /**
     * Scope for results with search volume.
     */
    public function scopeWithVolume(Builder $query): Builder
    {
        return $query->whereNotNull('search_volume')->where('search_volume', '>', 0);
    }

    /**
     * Scope for easy keywords.
     */
    public function scopeEasy(Builder $query, int $maxDifficulty = 30): Builder
    {
        return $query->where('keyword_difficulty', '<=', $maxDifficulty);
    }

    /**
     * Scope by intent.
     */
    public function scopeIntent(Builder $query, string $intent): Builder
    {
        return $query->where('search_intent', $intent);
    }

    /**
     * Scope ordered by search volume descending.
     */
    public function scopeOrderByVolume(Builder $query, string $direction = 'desc'): Builder
    {
        return $query->orderBy('search_volume', $direction);
    }

    /**
     * Scope ordered by difficulty ascending (easiest first).
     */
    public function scopeOrderByDifficulty(Builder $query, string $direction = 'asc'): Builder
    {
        return $query->orderBy('keyword_difficulty', $direction);
    }
}
