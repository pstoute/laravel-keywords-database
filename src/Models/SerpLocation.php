<?php

namespace Pstoute\KeywordsDatabase\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pstoute\KeywordsDatabase\Models\Concerns\UsesSharedConnection;

/**
 * SerpLocation Model
 *
 * Represents a geographic location for SERP searches.
 *
 * @property int $id
 * @property string $location_id
 * @property int $criteria_id
 * @property string $name
 * @property string|null $canonical_name
 * @property int|null $parent_id
 * @property string|null $country_code
 * @property string $target_type
 * @property string $status
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class SerpLocation extends Model
{
    use HasFactory, UsesSharedConnection;

    protected $table = 'serp_google_locations';

    protected $fillable = [
        'location_id',
        'criteria_id',
        'name',
        'canonical_name',
        'parent_id',
        'country_code',
        'target_type',
        'status',
    ];

    /**
     * Get the parent location.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(SerpLocation::class, 'parent_id');
    }

    /**
     * Get child locations.
     */
    public function children(): HasMany
    {
        return $this->hasMany(SerpLocation::class, 'parent_id');
    }

    /**
     * Get SERP results for this location.
     */
    public function serpResults(): HasMany
    {
        return $this->hasMany(SerpResult::class, 'location_id');
    }

    /**
     * Get keyword metrics for this location.
     */
    public function keywordMetrics(): HasMany
    {
        return $this->hasMany(KeywordLocationMetrics::class, 'location_id');
    }

    /**
     * Get research sessions for this location.
     */
    public function researchSessions(): HasMany
    {
        return $this->hasMany(KeywordResearchSession::class, 'location_id');
    }

    /**
     * Find or create a location.
     */
    public static function findOrCreateLocation(array $data): self
    {
        return static::firstOrCreate(
            ['criteria_id' => $data['criteria_id']],
            $data
        );
    }

    /**
     * Scope for active locations.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'Active');
    }

    /**
     * Scope for countries only.
     */
    public function scopeCountries(Builder $query): Builder
    {
        return $query->where('target_type', 'Country');
    }

    /**
     * Scope for a specific country.
     */
    public function scopeInCountry(Builder $query, string $countryCode): Builder
    {
        return $query->where('country_code', strtoupper($countryCode));
    }

    /**
     * Scope for a specific target type.
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('target_type', $type);
    }

    /**
     * Get the full location path (e.g., "New York, NY, United States").
     */
    public function getFullPathAttribute(): string
    {
        $path = [$this->name];
        $parent = $this->parent;

        while ($parent) {
            $path[] = $parent->name;
            $parent = $parent->parent;
        }

        return implode(', ', $path);
    }
}
