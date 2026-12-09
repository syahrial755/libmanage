<?php

namespace Tests\Unit;

use App\Services\BookSearch\RelevanceScorer;
use PHPUnit\Framework\TestCase;

class RelevanceScorerTest extends TestCase
{
    private RelevanceScorer $scorer;

    protected function setUp(): void
    {
        $this->scorer = new RelevanceScorer();
    }

    public function test_tokenize_normalizes_dedupes_and_drops_short_words(): void
    {
        $this->assertSame(['laskar', 'pelangi'], $this->scorer->tokenize('  Laskar,  PELANGI! laskar a '));
        $this->assertSame([], $this->scorer->tokenize('   '));
        $this->assertSame([], $this->scorer->tokenize(null));
    }

    public function test_tokenize_limits_token_count(): void
    {
        $tokens = $this->scorer->tokenize('aa bb cc dd ee ff gg hh');
        $this->assertCount(RelevanceScorer::MAX_TOKENS, $tokens);
    }

    public function test_title_outweighs_author_outweighs_description(): void
    {
        $title = $this->scorer->score('laut', 'Laut Bercerita', 'Leila', 'novel');
        $author = $this->scorer->score('laut', 'Novel', 'Laut Biru', 'cerita');
        $desc = $this->scorer->score('laut', 'Novel', 'Leila', 'kisah di laut');

        $this->assertSame(3, $title);
        $this->assertSame(2, $author);
        $this->assertSame(1, $desc);
        $this->assertTrue($title > $author && $author > $desc);
    }

    public function test_exact_title_and_phrase_bonus(): void
    {
        // 2 kata di judul (3+3) + bonus judul persis (10)
        $this->assertSame(16, $this->scorer->score('Laskar Pelangi', 'Laskar Pelangi', null, null));
        // 2 kata di judul (3+3) + bonus frasa utuh (4)
        $this->assertSame(10, $this->scorer->score('laskar pelangi', 'Kisah Laskar Pelangi Baru', null, null));
        // kata terpisah: tanpa bonus frasa
        $this->assertSame(6, $this->scorer->score('laskar pelangi', 'Pelangi dan Laskar', null, null));
    }

    public function test_all_fields_accumulate_and_no_match_is_zero(): void
    {
        $this->assertSame(6, $this->scorer->score('bumi', 'Bumi Manusia', 'Bumi Pram', 'bumi'));
        $this->assertSame(0, $this->scorer->score('xyz', 'Bumi Manusia', 'Pram', 'sejarah'));
        $this->assertSame(0, $this->scorer->score('', 'Bumi Manusia', 'Pram', 'sejarah'));
    }

    public function test_case_and_punctuation_insensitive(): void
    {
        $this->assertSame(
            $this->scorer->score('harry potter', 'Harry Potter', null, null),
            $this->scorer->score('HARRY, potter!', 'harry-potter', null, null)
        );
    }
}
