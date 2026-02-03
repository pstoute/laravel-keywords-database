<?php

namespace Pstoute\KeywordsDatabase\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Pstoute\KeywordsDatabase\Models\SharedKeyword;
use Pstoute\KeywordsDatabase\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SharedKeywordTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_create_a_keyword(): void
    {
        $keyword = SharedKeyword::create([
            'keyword' => 'test keyword',
            'source' => 'us',
        ]);

        $this->assertDatabaseHas('keywords', [
            'keyword' => 'test keyword',
            'source' => 'us',
        ]);
    }

    #[Test]
    public function it_can_find_or_create_a_keyword(): void
    {
        $keyword1 = SharedKeyword::findOrCreateKeyword('seo tools', 'us');
        $keyword2 = SharedKeyword::findOrCreateKeyword('seo tools', 'us');

        $this->assertEquals($keyword1->id, $keyword2->id);
        $this->assertEquals(1, SharedKeyword::count());
    }

    #[Test]
    public function it_normalizes_keywords_to_lowercase(): void
    {
        $keyword = SharedKeyword::findOrCreateKeyword('SEO Tools', 'us');

        $this->assertEquals('seo tools', $keyword->keyword);
    }

    #[Test]
    public function it_can_calculate_dominant_intent(): void
    {
        $keyword = SharedKeyword::create([
            'keyword' => 'buy seo software',
            'source' => 'us',
            'informational_probability' => 0.1,
            'navigational_probability' => 0.05,
            'commercial_probability' => 0.25,
            'transactional_probability' => 0.6,
        ]);

        $this->assertEquals('transactional', $keyword->getDominantIntent());
    }

    #[Test]
    public function it_returns_null_for_dominant_intent_when_no_probabilities(): void
    {
        $keyword = SharedKeyword::create([
            'keyword' => 'test keyword',
            'source' => 'us',
        ]);

        $this->assertNull($keyword->getDominantIntent());
    }
}
