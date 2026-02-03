<?php

namespace Pstoute\KeywordsDatabase\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Pstoute\KeywordsDatabase\Models\SharedKeyword findOrCreate(string $keyword, string $source = 'us')
 * @method static \Illuminate\Database\Eloquent\Collection bulkFindOrCreate(array $keywords, string $source = 'us')
 * @method static \Pstoute\KeywordsDatabase\Models\SharedKeyword|null find(string $keyword, string $source = 'us')
 * @method static \Illuminate\Database\Eloquent\Collection search(string $query, int $limit = 50)
 * @method static \Pstoute\KeywordsDatabase\Models\SharedKeyword|null getWithMetrics(string $keyword, int $locationId, string $source = 'us')
 * @method static bool isConfigured()
 * @method static array getConnectionStatus()
 *
 * @see \Pstoute\KeywordsDatabase\Services\SharedKeywordService
 */
class KeywordsDatabase extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'laravel-keywords-database';
    }
}
