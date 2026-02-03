<?php

namespace Pstoute\KeywordsDatabase\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pstoute\KeywordsDatabase\Models\Concerns\UsesSharedConnection;

/**
 * SerpResult Model
 *
 * Stores SERP results for keyword searches.
 *
 * @property int $id
 * @property int $keyword_id
 * @property int|null $country_id
 * @property int|null $domain_id
 * @property int|null $language_id
 * @property int|null $location_id
 * @property string $device
 * @property array|null $results
 * @property string $status
 * @property string|null $dataforseo_task_id
 * @property \Carbon\Carbon|null $searched_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class SerpResult extends Model
{
    use HasFactory, UsesSharedConnection;

    protected $table = 'serp_results';

    protected $fillable = [
        'keyword_id',
        'country_id',
        'domain_id',
        'language_id',
        'location_id',
        'device',
        'results',
        'status',
        'dataforseo_task_id',
        'searched_at',
    ];

    protected $casts = [
        'results' => 'array',
        'searched_at' => 'datetime',
    ];

    /**
     * Get the keyword.
     */
    public function keyword(): BelongsTo
    {
        return $this->belongsTo(SharedKeyword::class, 'keyword_id');
    }

    /**
     * Get the country.
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(SerpCountry::class, 'country_id');
    }

    /**
     * Get the domain.
     */
    public function domain(): BelongsTo
    {
        return $this->belongsTo(SerpDomain::class, 'domain_id');
    }

    /**
     * Get the language.
     */
    public function language(): BelongsTo
    {
        return $this->belongsTo(SerpLanguage::class, 'language_id');
    }

    /**
     * Get the location.
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(SerpLocation::class, 'location_id');
    }

    /**
     * Find existing SERP result.
     */
    public static function findExisting(
        int $keywordId,
        ?int $locationId,
        string $device = 'desktop'
    ): ?self {
        return static::where('keyword_id', $keywordId)
            ->where('location_id', $locationId)
            ->where('device', $device)
            ->first();
    }

    /**
     * Get position for a specific URL/domain in the results.
     */
    public function getPositionForUrl(?string $targetUrl): ?int
    {
        if (!$this->results || !$targetUrl) {
            return null;
        }

        $targetDomain = $this->extractDomain($targetUrl);
        $organicPosition = 0;

        foreach ($this->results as $result) {
            // Skip paid results
            if (isset($result['type']) && $result['type'] === 'paid') {
                continue;
            }

            $organicPosition++;

            if (isset($result['url'])) {
                $resultDomain = $this->extractDomain($result['url']);
                if ($this->domainsMatch($resultDomain, $targetDomain)) {
                    return $organicPosition;
                }
            }
        }

        return null;
    }

    /**
     * Check if URL appears in featured snippet.
     */
    public function hasFeaturedSnippet(?string $targetUrl): bool
    {
        if (!$this->results || empty($this->results[0]) || !$targetUrl) {
            return false;
        }

        $firstResult = $this->results[0];

        if (
            isset($firstResult['type']) &&
            $firstResult['type'] === 'featured_snippet' &&
            isset($firstResult['url'])
        ) {
            $targetDomain = $this->extractDomain($targetUrl);
            $resultDomain = $this->extractDomain($firstResult['url']);
            return $this->domainsMatch($resultDomain, $targetDomain);
        }

        return false;
    }

    /**
     * Check if result is expired.
     */
    public function isExpired(): bool
    {
        $expiryHours = config('laravel-keywords-database.serp_tasks.expiry_hours', 48);

        return $this->status === 'pending' &&
            $this->created_at->lt(now()->subHours($expiryHours));
    }

    /**
     * Check if result is fresh.
     */
    public function isFresh(): bool
    {
        $freshnessHours = config('laravel-keywords-database.freshness.serp_results_hours', 24);

        return $this->status === 'completed' &&
            $this->searched_at &&
            $this->searched_at->gt(now()->subHours($freshnessHours));
    }

    /**
     * Extract domain from URL.
     */
    protected function extractDomain(string $url): string
    {
        $url = strtolower(trim($url));

        if (!preg_match('#^https?://#', $url)) {
            $url = 'https://' . $url;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (!$host) {
            $host = preg_replace('#^https?://#', '', $url);
            $host = preg_replace('#/.*$#', '', $host);
        }

        return preg_replace('#^www\.#', '', $host);
    }

    /**
     * Check if two domains match.
     */
    protected function domainsMatch(string $domain1, string $domain2): bool
    {
        return $domain1 === $domain2;
    }

    /**
     * Scope for pending results.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for completed results.
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for expired results.
     */
    public function scopeExpired(Builder $query): Builder
    {
        $expiryHours = config('laravel-keywords-database.serp_tasks.expiry_hours', 48);

        return $query->where('status', 'pending')
            ->where('created_at', '<', now()->subHours($expiryHours));
    }

    /**
     * Scope for fresh results.
     */
    public function scopeFresh(Builder $query): Builder
    {
        $freshnessHours = config('laravel-keywords-database.freshness.serp_results_hours', 24);

        return $query->where('status', 'completed')
            ->where('searched_at', '>', now()->subHours($freshnessHours));
    }
}
