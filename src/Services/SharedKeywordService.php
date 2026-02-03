<?php

namespace Pstoute\KeywordsDatabase\Services;

use Illuminate\Database\Eloquent\Collection;
use Pstoute\KeywordsDatabase\Models\SharedKeyword;
use Pstoute\KeywordsDatabase\Models\KeywordLocationMetrics;
use Pstoute\KeywordsDatabase\Exceptions\SharedKeywordException;

class SharedKeywordService
{
    /**
     * Find or create a keyword.
     */
    public function findOrCreate(string $keyword, string $source = 'us'): SharedKeyword
    {
        return DatabaseConnectionHelper::executeWithRetry(function () use ($keyword, $source) {
            return SharedKeyword::findOrCreateKeyword($keyword, $source);
        });
    }

    /**
     * Bulk find or create keywords.
     *
     * @param array $keywords Array of keyword strings
     * @param string $source Country code or source identifier
     * @return Collection Collection of SharedKeyword models
     */
    public function bulkFindOrCreate(array $keywords, string $source = 'us'): Collection
    {
        return DatabaseConnectionHelper::executeWithRetry(function () use ($keywords, $source) {
            $results = collect();

            foreach ($keywords as $keyword) {
                $results->push(SharedKeyword::findOrCreateKeyword($keyword, $source));
            }

            return $results;
        });
    }

    /**
     * Find a keyword by text.
     */
    public function find(string $keyword, string $source = 'us'): ?SharedKeyword
    {
        return DatabaseConnectionHelper::executeWithRetry(function () use ($keyword, $source) {
            return SharedKeyword::findByKeyword($keyword, $source);
        });
    }

    /**
     * Search keywords by partial match.
     *
     * @param string $query The search query
     * @param int $limit Maximum results to return
     * @return Collection
     */
    public function search(string $query, int $limit = 50): Collection
    {
        return DatabaseConnectionHelper::executeWithRetry(function () use ($query, $limit) {
            return SharedKeyword::where('keyword', 'ilike', '%' . $query . '%')
                ->orderByRaw("CASE WHEN keyword = ? THEN 0 ELSE 1 END", [strtolower($query)])
                ->limit($limit)
                ->get();
        });
    }

    /**
     * Get a keyword with its location-specific metrics.
     */
    public function getWithMetrics(string $keyword, int $locationId, string $source = 'us'): ?SharedKeyword
    {
        return DatabaseConnectionHelper::executeWithRetry(function () use ($keyword, $locationId, $source) {
            return SharedKeyword::where('keyword', strtolower(trim($keyword)))
                ->where('source', $source)
                ->with(['locationMetrics' => function ($query) use ($locationId) {
                    $query->where('location_id', $locationId);
                }])
                ->first();
        });
    }

    /**
     * Get or create metrics for a keyword/location combination.
     */
    public function getOrCreateMetrics(int $keywordId, int $locationId): KeywordLocationMetrics
    {
        return DatabaseConnectionHelper::executeWithRetry(function () use ($keywordId, $locationId) {
            return KeywordLocationMetrics::findOrCreateForKeywordLocation($keywordId, $locationId);
        });
    }

    /**
     * Update keyword metrics.
     */
    public function updateMetrics(int $keywordId, int $locationId, array $metrics): KeywordLocationMetrics
    {
        return DatabaseConnectionHelper::executeWithRetry(function () use ($keywordId, $locationId, $metrics) {
            $metricsModel = KeywordLocationMetrics::findOrCreateForKeywordLocation($keywordId, $locationId);
            $metricsModel->update(array_merge($metrics, ['fetched_at' => now()]));
            return $metricsModel->fresh();
        });
    }

    /**
     * Get keywords that need metrics refresh.
     *
     * @param int $locationId The location to check
     * @param int $limit Maximum keywords to return
     * @return Collection Keywords that need refreshing
     */
    public function getKeywordsNeedingMetricsRefresh(int $locationId, int $limit = 100): Collection
    {
        return DatabaseConnectionHelper::executeWithRetry(function () use ($locationId, $limit) {
            return SharedKeyword::whereDoesntHave('locationMetrics', function ($query) use ($locationId) {
                $query->where('location_id', $locationId)->fresh();
            })
            ->limit($limit)
            ->get();
        });
    }

    /**
     * Check if the shared keywords database is configured.
     */
    public function isConfigured(): bool
    {
        return DatabaseConnectionHelper::isConfigured();
    }

    /**
     * Get database connection status.
     */
    public function getConnectionStatus(): array
    {
        return DatabaseConnectionHelper::getConnectionStatus();
    }

    /**
     * Get statistics about the shared keywords database.
     */
    public function getStats(): array
    {
        return DatabaseConnectionHelper::executeWithRetry(function () {
            return [
                'total_keywords' => SharedKeyword::count(),
                'keywords_with_analysis' => SharedKeyword::whereNotNull('analysis')->count(),
                'total_metrics' => KeywordLocationMetrics::count(),
                'stale_metrics' => KeywordLocationMetrics::stale()->count(),
            ];
        });
    }
}
