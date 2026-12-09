<?php

namespace App\Services\BookSearch;

/**
 * Algoritma 4: skor relevansi pencarian buku (murni PHP, tanpa database).
 *
 * Langkah:
 *  1. Normalisasi kueri: huruf kecil, pisah per kata (huruf/angka), buang kata < 2 huruf,
 *     buang duplikat, maksimal MAX_TOKENS kata.
 *  2. Untuk tiap kata: +3 jika ada di judul, +2 jika ada di nama penulis, +1 jika ada di deskripsi.
 *  3. Bonus: judul sama persis dengan kueri +10; kueri (2+ kata) utuh ada di judul +4.
 *  4. Urutkan skor menurun; skor sama diurutkan judul A-Z (dilakukan oleh BookSearchService).
 */
final class RelevanceScorer
{
    public const W_TITLE = 3;
    public const W_AUTHOR = 2;
    public const W_DESCRIPTION = 1;
    public const BONUS_EXACT_TITLE = 10;
    public const BONUS_PHRASE_IN_TITLE = 4;
    public const MAX_TOKENS = 6;

    /** @return string[] */
    public function tokenize(?string $query): array
    {
        $normalized = $this->normalize($query);
        if ($normalized === '') {
            return [];
        }

        $tokens = [];
        foreach (explode(' ', $normalized) as $word) {
            if (mb_strlen($word) >= 2) {
                $tokens[$word] = true;
            }
        }

        return array_slice(array_keys($tokens), 0, self::MAX_TOKENS);
    }

    public function normalize(?string $text): string
    {
        $text = mb_strtolower((string) $text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? '';

        return trim($text);
    }

    public function score(string $query, ?string $title, ?string $author, ?string $description): int
    {
        $tokens = $this->tokenize($query);
        if ($tokens === []) {
            return 0;
        }

        $t = $this->normalize($title);
        $a = $this->normalize($author);
        $d = $this->normalize($description);

        $score = 0;
        foreach ($tokens as $token) {
            if (str_contains($t, $token)) {
                $score += self::W_TITLE;
            }
            if (str_contains($a, $token)) {
                $score += self::W_AUTHOR;
            }
            if (str_contains($d, $token)) {
                $score += self::W_DESCRIPTION;
            }
        }

        $phrase = implode(' ', $tokens);
        if ($t !== '' && $t === $phrase) {
            $score += self::BONUS_EXACT_TITLE;
        } elseif (count($tokens) > 1 && str_contains($t, $phrase)) {
            $score += self::BONUS_PHRASE_IN_TITLE;
        }

        return $score;
    }
}
