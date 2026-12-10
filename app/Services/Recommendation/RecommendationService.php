<?php

namespace App\Services\Recommendation;

use App\Models\Book;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rekomendasi buku untuk anggota (algoritma 5). Dipakai katalog; anggota 5 boleh memakainya di dashboard:
 *
 *   app(RecommendationService::class)->forUser($user, 6);   // Collection<Book>
 *
 * Tiap Book punya atribut ->recommendation_score dan ->recommendation_reason.
 * Riwayat pinjam = baris loan_details milik loans anggota tersebut (termasuk yang sedang dipinjam).
 * Buku yang sudah pernah dipinjam tidak direkomendasikan lagi.
 */
class RecommendationService
{
    public const CANDIDATE_LIMIT = 2000;

    public function __construct(private RecommendationScorer $scorer)
    {
    }

    public function forUser(User $user, int $limit = 6): Collection
    {
        $memberId = Member::where('user_id', $user->getKey())->value('id');

        return $memberId ? $this->forMember((int) $memberId, $limit) : collect();
    }

    public function forMember(int $memberId, int $limit = 6): Collection
    {
        $history = DB::table('loan_details')
            ->join('loans', 'loans.id', '=', 'loan_details.loan_id')
            ->join('books', 'books.id', '=', 'loan_details.book_id')
            ->where('loans.member_id', $memberId)
            ->get(['books.id', 'books.category_id', 'books.author_id']);

        $categoryCounts = $history->whereNotNull('category_id')->countBy('category_id')->all();
        $authorCounts = $history->whereNotNull('author_id')->countBy('author_id')->all();
        $borrowedIds = $history->pluck('id')->unique()->values()->all();

        $popularity = DB::table('loan_details')
            ->select('book_id', DB::raw('count(*) as total'))
            ->groupBy('book_id')
            ->pluck('total', 'book_id')
            ->map(fn ($n) => (int) $n)
            ->all();

        $candidates = Book::query()
            ->whereNotIn('id', $borrowedIds)
            ->limit(self::CANDIDATE_LIMIT)
            ->get(['id', 'title', 'category_id', 'author_id'])
            ->map(fn (Book $b) => [
                'id' => (int) $b->id,
                'title' => (string) $b->title,
                'category_id' => $b->category_id !== null ? (int) $b->category_id : null,
                'author_id' => $b->author_id !== null ? (int) $b->author_id : null,
            ])->all();

        $ranked = $this->scorer->rank($candidates, $categoryCounts, $authorCounts, $popularity, $limit);
        if ($ranked === []) {
            return collect();
        }

        $books = Book::with(['author', 'category'])
            ->whereIn('id', array_column($ranked, 'id'))
            ->get()
            ->keyBy('id');

        return collect($ranked)->map(function (array $row) use ($books) {
            $book = $books->get($row['id']);
            $book?->setAttribute('recommendation_score', $row['score']);
            $book?->setAttribute('recommendation_reason', $row['reason']);

            return $book;
        })->filter()->values();
    }
}
