<?php

namespace App\Services\Cover;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Mencari cover (dan ISBN) buku dari internet: Open Library (berdasarkan ISBN), lalu
 * Google Books, lalu pencarian Open Library. Tidak butuh API key maupun ekstensi GD.
 *
 * Hasil: ['bytes' => string, 'ext' => 'jpg'|'png', 'source' => string, 'isbn' => ?string]
 * atau null bila tidak ketemu.
 */
class CoverFetcher
{
    /** Ukuran minimal gambar valid (px) dan ukuran file (byte); di bawah ini dianggap placeholder. */
    public const MIN_WIDTH = 120;
    public const MIN_HEIGHT = 160;
    public const MIN_BYTES = 3000;

    public function __construct(private bool $verifySsl = true)
    {
    }

    public function fetch(string $title, string $author, ?string $isbn = null): ?array
    {
        $isbn = $isbn ? preg_replace('/[^0-9Xx]/', '', $isbn) : null;

        if ($isbn) {
            $img = $this->download("https://covers.openlibrary.org/b/isbn/{$isbn}-L.jpg?default=false");
            if ($img) {
                return $img + ['source' => 'Open Library (ISBN)', 'isbn' => null];
            }
        }

        $found = $this->fromGoogleBooks($title, $author);
        if ($found) {
            return $found;
        }

        return $this->fromOpenLibrarySearch($title, $author);
    }

    private function fromGoogleBooks(string $title, string $author): ?array
    {
        $data = $this->getJson('https://www.googleapis.com/books/v1/volumes', [
            'q' => 'intitle:' . $this->mainTitle($title) . '+inauthor:' . $this->lastWord($author),
            'maxResults' => 8,
            'printType' => 'books',
        ]);

        foreach ($data['items'] ?? [] as $item) {
            $info = $item['volumeInfo'] ?? [];
            $links = $info['imageLinks'] ?? [];
            $url = $links['thumbnail'] ?? $links['smallThumbnail'] ?? null;

            if (!$url || !self::titleMatches($title, (string) ($info['title'] ?? ''))) {
                continue;
            }

            $img = $this->download(self::upgradeGoogleThumbnail($url));
            if (!$img) {
                continue;
            }

            return $img + [
                'source' => 'Google Books',
                'isbn' => self::pickIsbn13($info['industryIdentifiers'] ?? []),
            ];
        }

        return null;
    }

    private function fromOpenLibrarySearch(string $title, string $author): ?array
    {
        $data = $this->getJson('https://openlibrary.org/search.json', [
            'title' => $this->mainTitle($title),
            'author' => $author,
            'limit' => 5,
            'fields' => 'title,cover_i,isbn',
        ]);

        foreach ($data['docs'] ?? [] as $doc) {
            if (empty($doc['cover_i']) || !self::titleMatches($title, (string) ($doc['title'] ?? ''))) {
                continue;
            }

            $img = $this->download("https://covers.openlibrary.org/b/id/{$doc['cover_i']}-L.jpg?default=false");
            if ($img) {
                return $img + ['source' => 'Open Library (pencarian)', 'isbn' => null];
            }
        }

        return null;
    }

    // ---- fungsi murni (mudah diuji) ----

    /** Perbesar thumbnail Google Books: https, zoom=0, tanpa efek lipatan halaman. */
    public static function upgradeGoogleThumbnail(string $url): string
    {
        $url = preg_replace('#^http://#', 'https://', $url);
        $url = str_replace('&edge=curl', '', $url);

        return preg_replace('/zoom=\d/', 'zoom=0', $url);
    }

    /** Cocokkan judul tanpa memedulikan huruf besar, tanda baca, dan subjudul. */
    public static function titleMatches(string $wanted, string $found): bool
    {
        $a = self::normalize(self::stripSubtitle($wanted));
        $b = self::normalize(self::stripSubtitle($found));

        if ($a === '' || $b === '') {
            return false;
        }

        return $a === $b || str_contains($b, $a) || str_contains($a, $b);
    }

    /** Ambil ISBN-13 dari daftar industryIdentifiers Google Books. */
    public static function pickIsbn13(array $identifiers): ?string
    {
        foreach ($identifiers as $id) {
            if (($id['type'] ?? '') === 'ISBN_13' && preg_match('/^\d{13}$/', (string) ($id['identifier'] ?? ''))) {
                return $id['identifier'];
            }
        }

        return null;
    }

    /** Kembalikan ['ext' => ..., 'bytes' => ...] bila $bytes benar-benar gambar cover; selain itu null. */
    public static function validateImage(string $bytes): ?array
    {
        if (strlen($bytes) < self::MIN_BYTES) {
            return null;
        }

        $info = @getimagesizefromstring($bytes);
        if (!$info || $info[0] < self::MIN_WIDTH || $info[1] < self::MIN_HEIGHT) {
            return null;
        }

        $ext = match ($info[2]) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            default => null,
        };

        return $ext ? ['ext' => $ext, 'bytes' => $bytes] : null;
    }

    public static function stripSubtitle(string $title): string
    {
        return trim(preg_split('/[:(]/', $title)[0]);
    }

    private static function normalize(string $text): string
    {
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9 ]+/', ' ', $text);

        return trim(preg_replace('/\s+/', ' ', $text));
    }

    private function mainTitle(string $title): string
    {
        return self::stripSubtitle($title);
    }

    private function lastWord(string $author): string
    {
        $parts = preg_split('/\s+/', trim(preg_replace('/&.*$/', '', $author)));

        return end($parts) ?: $author;
    }

    // ---- HTTP ----

    private function client(): PendingRequest
    {
        $client = Http::timeout(20)
            ->retry(2, 800, throw: false)
            ->withUserAgent('LibManage/1.0 (proyek kuliah; katalog perpustakaan)');

        return $this->verifySsl ? $client : $client->withoutVerifying();
    }

    private function getJson(string $url, array $query): array
    {
        try {
            $res = $this->client()->get($url, $query);

            return $res->successful() ? ($res->json() ?? []) : [];
        } catch (Throwable) {
            return [];
        }
    }

    private function download(string $url): ?array
    {
        try {
            $res = $this->client()->get($url);

            return $res->successful() ? self::validateImage($res->body()) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
