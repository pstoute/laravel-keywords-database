<?php

namespace Pstoute\KeywordsDatabase\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pstoute\KeywordsDatabase\Models\Concerns\UsesSharedConnection;

/**
 * SerpDomain Model
 *
 * Represents a Google domain for SERP searches.
 *
 * @property int $id
 * @property string $domain
 * @property string|null $tld
 * @property int|null $country_id
 * @property bool $is_active
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class SerpDomain extends Model
{
    use HasFactory, UsesSharedConnection;

    protected $table = 'serp_google_domains';

    protected $fillable = [
        'domain',
        'tld',
        'country_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the country.
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(SerpCountry::class, 'country_id');
    }

    /**
     * Get SERP results for this domain.
     */
    public function serpResults(): HasMany
    {
        return $this->hasMany(SerpResult::class, 'domain_id');
    }

    /**
     * Find by domain name.
     */
    public static function findByDomain(string $domain): ?self
    {
        return static::where('domain', strtolower($domain))->first();
    }

    /**
     * Scope for active domains.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
