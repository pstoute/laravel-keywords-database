<?php

namespace Pstoute\KeywordsDatabase\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pstoute\KeywordsDatabase\Models\Concerns\UsesSharedConnection;

/**
 * SerpLanguage Model
 *
 * Represents a language for SERP searches.
 *
 * @property int $id
 * @property string $language_code
 * @property string $language_name
 * @property bool $is_active
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class SerpLanguage extends Model
{
    use HasFactory, UsesSharedConnection;

    protected $table = 'serp_google_languages';

    protected $fillable = [
        'language_code',
        'language_name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get SERP results for this language.
     */
    public function serpResults(): HasMany
    {
        return $this->hasMany(SerpResult::class, 'language_id');
    }

    /**
     * Find by language code.
     */
    public static function findByCode(string $code): ?self
    {
        return static::where('language_code', strtolower($code))->first();
    }

    /**
     * Scope for active languages.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
