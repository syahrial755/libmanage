<?php

namespace Tests\Unit;

use App\Services\Recommendation\RecommendationScorer as S;
use PHPUnit\Framework\TestCase;

class RecommendationScorerTest extends TestCase
{
    private S $scorer;

    protected function setUp(): void
    {
        $this->scorer = new S();
    }

    private function book(int $id, ?int $cat, ?int $author, string $title): array
    {
        return ['id' => $id, 'category_id' => $cat, 'author_id' => $author, 'title' => $title];
    }

    public function test_score_uses_category_and_author_weights(): void
    {
        $this->assertSame(8, $this->scorer->score([1 => 2], [5 => 1], 1, 5)); // 3*2 + 2*1
        $this->assertSame(6, $this->scorer->score([1 => 2], [5 => 1], 1, 9));
        $this->assertSame(2, $this->scorer->score([1 => 2], [5 => 1], 2, 5));
        $this->assertSame(0, $this->scorer->score([1 => 2], [5 => 1], null, null));
        $this->assertSame(0, $this->scorer->score([], [], 1, 5));
    }

    public function test_rank_orders_by_score_then_fills_with_popular_books(): void
    {
        $candidates = [
            $this->book(1, 1, 9, 'A'),   // kategori cocok: 6
            $this->book(2, 2, 5, 'B'),   // penulis cocok: 2
            $this->book(3, 3, 3, 'C'),   // tak cocok, populer
            $this->book(4, 1, 5, 'D'),   // keduanya: 8
            $this->book(5, 3, 3, 'E'),   // tak cocok, tak populer -> tidak masuk
        ];

        $result = $this->scorer->rank($candidates, [1 => 2], [5 => 1], [3 => 10], 10);

        $this->assertSame([4, 1, 2, 3], array_column($result, 'id'));
        $this->assertSame([8, 6, 2, 0], array_column($result, 'score'));
        $this->assertSame(
            [S::REASON_BOTH, S::REASON_CATEGORY, S::REASON_AUTHOR, S::REASON_POPULAR],
            array_column($result, 'reason')
        );
    }

    public function test_ties_break_by_popularity_then_title(): void
    {
        $candidates = [
            $this->book(1, 1, null, 'Zeta'),
            $this->book(2, 1, null, 'Alfa'),
            $this->book(3, 1, null, 'Beta'),
        ];

        // skor sama (3); Zeta paling populer; Alfa dan Beta sama populer -> judul A-Z
        $result = $this->scorer->rank($candidates, [1 => 1], [], [1 => 5, 2 => 1, 3 => 1], 10);

        $this->assertSame([1, 2, 3], array_column($result, 'id'));
    }

    public function test_limit_is_respected_and_no_history_falls_back_to_popular(): void
    {
        $candidates = [
            $this->book(1, 1, 1, 'A'), $this->book(2, 1, 1, 'B'), $this->book(3, 1, 1, 'C'),
        ];

        $popular = $this->scorer->rank($candidates, [], [], [1 => 2, 2 => 7, 3 => 4], 2);
        $this->assertSame([2, 3], array_column($popular, 'id'));
        $this->assertSame([0, 0], array_column($popular, 'score'));

        $this->assertSame([], $this->scorer->rank($candidates, [], [], [], 5)); // belum ada peminjaman sama sekali
        $this->assertSame([], $this->scorer->rank($candidates, [], [], [1 => 1], 0));
    }
}
