<?php

namespace Pstoute\KeywordsDatabase\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pstoute\KeywordsDatabase\Models\Concerns\UsesSharedConnection;

/**
 * SerpCountry Model
 *
 * Represents a country for SERP searches.
 *
 * @property int $id
 * @property string $country_code
 * @property string $country_name
 * @property string|null $google_domain
 * @property bool $is_active
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class SerpCountry extends Model
{
    use HasFactory, UsesSharedConnection;

    protected $table = 'serp_google_countries';

    protected $fillable = [
        'country_code',
        'country_name',
        'google_domain',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get domains for this country.
     */
    public function domains(): HasMany
    {
        return $this->hasMany(SerpDomain::class, 'country_id');
    }

    /**
     * Get SERP results for this country.
     */
    public function serpResults(): HasMany
    {
        return $this->hasMany(SerpResult::class, 'country_id');
    }

    /**
     * Find by country code.
     */
    public static function findByCode(string $code): ?self
    {
        return static::where('country_code', strtoupper($code))->first();
    }

    /**
     * Scope for active countries.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
