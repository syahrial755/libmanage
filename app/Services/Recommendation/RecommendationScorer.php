<?php

namespace App\Services\Recommendation;

/**
 * Algoritma 5: rekomendasi buku content-based (murni PHP, tanpa database).
 *
 * Profil minat anggota = berapa kali ia meminjam buku dari tiap kategori dan tiap penulis.
 * Skor buku kandidat = 3 x (jumlah pinjam kategori yang sama) + 2 x (jumlah pinjam penulis yang sama).
 * Urutan: skor menurun, lalu popularitas (jumlah peminjaman semua anggota) menurun, lalu judul A-Z.
 * Fallback: jika skor positif kurang dari batas, sisanya diisi buku terpopuler (popularitas > 0).
 */
final class RecommendationScorer
{
    public const W_CATEGORY = 3;
    public const W_AUTHOR = 2;

    public const REASON_BOTH = 'Kategori dan penulis yang sering Anda pinjam';
    public const REASON_CATEGORY = 'Sesuai kategori yang sering Anda pinjam';
    public const REASON_AUTHOR = 'Penulis yang pernah Anda pinjam';
    public const REASON_POPULAR = 'Populer di perpustakaan';

    /**
     * @param array<int,int> $categoryCounts category_id => jumlah pinjam anggota
     * @param array<int,int> $authorCounts   author_id => jumlah pinjam anggota
     */
    public function score(array $categoryCounts, array $authorCounts, ?int $categoryId, ?int $authorId): int
    {
        return self::W_CATEGORY * ($categoryId !== null ? ($categoryCounts[$categoryId] ?? 0) : 0)
            + self::W_AUTHOR * ($authorId !== null ? ($authorCounts[$authorId] ?? 0) : 0);
    }

    /**
     * @param array<int,array{id:int,category_id:?int,author_id:?int,title:string}> $candidates
     * @param array<int,int> $categoryCounts
     * @param array<int,int> $authorCounts
     * @param array<int,int> $popularity book_id => jumlah peminjaman
     * @return array<int,array{id:int,score:int,reason:string}>
     */
    public function rank(array $candidates, array $categoryCounts, array $authorCounts, array $popularity, int $limit): array
    {
        $scored = [];
        $fallback = [];

        foreach ($candidates as $book) {
            $catHit = $book['category_id'] !== null && isset($categoryCounts[$book['category_id']]);
            $authHit = $book['author_id'] !== null && isset($authorCounts[$book['author_id']]);
            $score = $this->score($categoryCounts, $authorCounts, $book['category_id'], $book['author_id']);
            $pop = $popularity[$book['id']] ?? 0;

            $row = ['id' => $book['id'], 'title' => mb_strtolower($book['title']), 'pop' => $pop, 'score' => $score];

            if ($score > 0) {
                $row['reason'] = $catHit && $authHit ? self::REASON_BOTH : ($catHit ? self::REASON_CATEGORY : self::REASON_AUTHOR);
                $scored[] = $row;
            } elseif ($pop > 0) {
                $row['reason'] = self::REASON_POPULAR;
                $fallback[] = $row;
            }
        }

        usort($scored, function ($a, $b) {
            return [$b['score'], $b['pop']] <=> [$a['score'], $a['pop']] ?: [$a['title'], $a['id']] <=> [$b['title'], $b['id']];
        });
        usort($fallback, function ($a, $b) {
            return $b['pop'] <=> $a['pop'] ?: [$a['title'], $a['id']] <=> [$b['title'], $b['id']];
        });

        $result = [];
        foreach (array_slice(array_merge($scored, $fallback), 0, max(0, $limit)) as $row) {
            $result[] = ['id' => $row['id'], 'score' => $row['score'], 'reason' => $row['reason']];
        }

        return $result;
    }
}
