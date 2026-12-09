<?php

namespace App\Services\BookSearch;

use App\Models\Book;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Pencarian + filter buku. Dipakai staf (books.index) dan boleh dipakai anggota 3 untuk katalog:
 *
 *   app(BookSearchService::class)->search($q, ['category_id' => 2, 'available' => true]);
 *
 * Filter: category_id, author_id, publisher_id, available (stok > 0).
 * Jika $q kosong -> urut judul A-Z. Jika ada $q -> urut skor relevansi (lihat RelevanceScorer);
 * tiap buku hasil punya atribut ->relevance.
 */
class BookSearchService
{
    public const CANDIDATE_LIMIT = 500;

    public function __construct(private RelevanceScorer $scorer)
    {
    }

    public function search(?string $q, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Book::query()->with(['author', 'category', 'publisher']);

        foreach (['category_id', 'author_id', 'publisher_id'] as $key) {
            if (!empty($filters[$key])) {
                $query->where('books.' . $key, (int) $filters[$key]);
            }
        }
        if (!empty($filters['available'])) {
            $query->where('books.stock', '>', 0);
        }

        $tokens = $this->scorer->tokenize($q);
        if ($tokens === []) {
            return $query->orderBy('books.title')->paginate($perPage)->withQueryString();
        }

        $query->where(function ($where) use ($tokens) {
            foreach ($tokens as $token) {
                $like = '%' . $this->escapeLike($token) . '%';
                $where->orWhere('books.title', 'like', $like)
                    ->orWhere('books.description', 'like', $like)
                    ->orWhereHas('author', fn ($a) => $a->where('name', 'like', $like));
            }
        });

        $ranked = $query->limit(self::CANDIDATE_LIMIT)->get()
            ->each(function (Book $book) use ($q) {
                $book->setAttribute('relevance', $this->scorer->score(
                    (string) $q,
                    $book->title,
                    $book->author?->name,
                    $book->description
                ));
            })
            ->sortBy([['relevance', 'desc'], ['title', 'asc']])
            ->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(
            $ranked->forPage($page, $perPage)->values(),
            $ranked->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]
        );

        return $paginator->withQueryString();
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
