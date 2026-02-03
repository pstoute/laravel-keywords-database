<?php

namespace Pstoute\KeywordsDatabase\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pstoute\KeywordsDatabase\Models\Concerns\UsesSharedConnection;

/**
 * KeywordHistory Model
 *
 * Stores monthly historical data for keywords.
 *
 * @property int $id
 * @property int $keyword_id
 * @property string $month
 * @property int|null $search_volume
 * @property float|null $cpc
 * @property int|null $difficulty
 * @property float|null $competition
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class KeywordHistory extends Model
{
    use HasFactory, UsesSharedConnection;

    protected $table = 'keyword_histories';

    protected $fillable = [
        'keyword_id',
        'month',
        'search_volume',
        'cpc',
        'difficulty',
        'competition',
    ];

    protected $casts = [
        'search_volume' => 'integer',
        'cpc' => 'decimal:2',
        'difficulty' => 'integer',
        'competition' => 'decimal:4',
    ];

    /**
     * Get the keyword.
     */
    public function keyword(): BelongsTo
    {
        return $this->belongsTo(SharedKeyword::class, 'keyword_id');
    }

    /**
     * Get or create history for a keyword and month.
     */
    public static function findOrCreateForMonth(int $keywordId, string $month, array $data = []): self
    {
        return static::firstOrCreate(
            [
                'keyword_id' => $keywordId,
                'month' => $month,
            ],
            $data
        );
    }
}
