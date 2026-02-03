<?php

namespace Pstoute\KeywordsDatabase\Contracts;

use Pstoute\KeywordsDatabase\Models\SharedKeyword;
use Pstoute\KeywordsDatabase\Models\KeywordLocationMetrics;

/**
 * Interface for keyword data providers (DataForSEO, SerpApi, etc.)
 *
 * Implement this interface to integrate your preferred SERP/keyword data provider.
 */
interface KeywordProviderInterface
{
    /**
     * Fetch keyword metrics for a specific location.
     *
     * @param string $keyword The keyword to fetch metrics for
     * @param int $locationId The location ID (from serp_google_locations)
     * @param string $languageCode The language code (e.g., 'en')
     * @return array{
     *     search_volume: int|null,
     *     cpc: float|null,
     *     competition: float|null,
     *     competition_level: string|null,
     *     keyword_difficulty: float|null,
     *     search_intent: string|null,
     *     monthly_searches: array|null
     * }
     */
    public function fetchKeywordMetrics(string $keyword, int $locationId, string $languageCode = 'en'): array;

    /**
     * Fetch SERP results for a keyword.
     *
     * @param string $keyword The keyword to search
     * @param int $locationId The location ID
     * @param string $device The device type ('desktop' or 'mobile')
     * @param string $languageCode The language code
     * @return array{
     *     results: array,
     *     searched_at: \DateTimeInterface,
     *     task_id: string|null
     * }
     */
    public function fetchSerpResults(
        string $keyword,
        int $locationId,
        string $device = 'desktop',
        string $languageCode = 'en'
    ): array;

    /**
     * Fetch keyword suggestions/ideas.
     *
     * @param string $seedKeyword The seed keyword for research
     * @param int $locationId The location ID
     * @param array $options Additional options (limit, include_questions, etc.)
     * @return array<int, array{
     *     keyword: string,
     *     search_volume: int|null,
     *     cpc: float|null,
     *     competition: float|null,
     *     keyword_difficulty: float|null,
     *     search_intent: string|null
     * }>
     */
    public function fetchKeywordSuggestions(string $seedKeyword, int $locationId, array $options = []): array;

    /**
     * Fetch location data (countries, cities, etc.)
     *
     * @return array<int, array{
     *     location_code: int,
     *     location_name: string,
     *     country_iso_code: string|null,
     *     location_type: string
     * }>
     */
    public function fetchLocations(): array;

    /**
     * Check if the provider is properly configured.
     */
    public function isConfigured(): bool;

    /**
     * Get the provider name.
     */
    public function getName(): string;
}
