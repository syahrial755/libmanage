<?php

namespace Database\Seeders;

use App\Models\Book;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Membuat cover contoh (gambar SVG orisinal berisi judul, penulis, dan motif sesuai
 * kategori) untuk buku yang belum punya cover, supaya katalog tampil menarik saat demo.
 *
 * - Tidak butuh ekstensi GD maupun internet. Wajib: php artisan storage:link
 * - Aman dijalankan ulang: cover contoh (covers/seed-*.svg) dibuat ulang agar mengikuti
 *   desain terbaru, sedangkan cover yang diunggah manual lewat Kelola Buku tidak disentuh.
 */
class CoverSeeder extends Seeder
{
    /** Pasangan warna [gelap, tengah, terang] per kategori. */
    private const THEMES = [
        'Teknologi'         => ['#0b3a6f', '#1d6fd1', '#9cd0ff'],
        'Sains'             => ['#064e3b', '#10936b', '#9be8c6'],
        'Fiksi'             => ['#5b1038', '#b8316f', '#ffb3d1'],
        'Sejarah'           => ['#5a3510', '#b0722a', '#f4d29b'],
        'Bisnis'            => ['#3b2a0a', '#c98a12', '#ffe08a'],
        'Fantasi'           => ['#1e1b5c', '#5b44d6', '#cbbcff'],
        'Anak-anak'         => ['#7a2a00', '#f06a1b', '#ffd2a8'],
        'Pengembangan Diri' => ['#0a4a4f', '#1aa6ad', '#a6f0f3'],
    ];

    private const DEFAULT_THEME = ['#2d3748', '#4a5568', '#cbd5e0'];

    public function run(): void
    {
        $disk = Storage::disk('public');

        foreach (Book::with(['author', 'category'])->get() as $book) {
            $isSeedCover = is_string($book->cover_path) && str_starts_with($book->cover_path, 'covers/seed-');

            // Jangan timpa cover yang diunggah manual.
            if ($book->cover_path && !$isSeedCover && $disk->exists($book->cover_path)) {
                continue;
            }

            $path = 'covers/seed-' . $book->id . '.svg';
            $disk->put($path, $this->svg(
                $book->title,
                (string) $book->author?->name,
                (string) $book->category?->name,
                $book->id
            ));
            $book->forceFill(['cover_path' => $path])->save();
        }
    }

    public function svg(string $title, string $author, string $category, int $seed): string
    {
        [$dark, $mid, $light] = self::THEMES[$category] ?? self::DEFAULT_THEME;
        $uid = 'g' . $seed;

        $lines = $this->wrap($title, 14, 4);
        $text = '';
        $y = 262;
        foreach ($lines as $line) {
            $text .= '<text x="150" y="' . $y . '" text-anchor="middle" font-family="Georgia, \'Times New Roman\', serif" '
                . 'font-size="25" font-weight="bold" fill="#ffffff">' . $this->e($line) . '</text>';
            $y += 32;
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 450" width="300" height="450">'
            . '<defs>'
            . '<linearGradient id="' . $uid . 'a" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0" stop-color="' . $mid . '"/><stop offset="1" stop-color="' . $dark . '"/></linearGradient>'
            . '<linearGradient id="' . $uid . 'b" x1="0" y1="0" x2="0" y2="1">'
            . '<stop offset="0" stop-color="#000000" stop-opacity="0"/><stop offset="1" stop-color="#000000" stop-opacity="0.45"/></linearGradient>'
            . '</defs>'
            . '<rect width="300" height="450" fill="url(#' . $uid . 'a)"/>'
            . $this->motif($category, $seed, $light)
            . '<rect y="215" width="300" height="235" fill="url(#' . $uid . 'b)"/>'
            . '<rect x="0" y="0" width="14" height="450" fill="#000000" opacity="0.22"/>'
            . '<rect x="14" y="0" width="2" height="450" fill="#ffffff" opacity="0.25"/>'
            . '<rect x="48" y="226" width="204" height="3" fill="' . $light . '"/>'
            . $text
            . '<text x="150" y="410" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" '
            . 'font-size="15" letter-spacing="1" fill="' . $light . '">' . $this->e(mb_strtoupper($author)) . '</text>'
            . '<text x="150" y="432" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" '
            . 'font-size="10" letter-spacing="3" fill="#ffffff" opacity="0.6">' . $this->e(mb_strtoupper($category ?: 'BUKU')) . '</text>'
            . '</svg>';
    }

    /** Motif dekoratif orisinal (area atas, y 30 sampai 210), menurut kategori. */
    private function motif(string $category, int $seed, string $light): string
    {
        $c = $light;
        switch ($category) {
            case 'Teknologi':
                $s = '<g stroke="' . $c . '" stroke-width="2" fill="none" opacity="0.8">'
                    . '<path d="M50 70h70v40h60v-50h70"/><path d="M50 150h50v-30h80v60h70"/><path d="M90 190v-35h40"/></g>';
                foreach ([[50, 70], [120, 110], [180, 60], [250, 60], [100, 150], [180, 120], [250, 180], [90, 190]] as [$x, $y]) {
                    $s .= '<circle cx="' . $x . '" cy="' . $y . '" r="6" fill="' . $c . '"/>';
                }
                return $s;
            case 'Sains':
                return '<g fill="none" stroke="' . $c . '" stroke-width="2" opacity="0.85">'
                    . '<ellipse cx="150" cy="120" rx="95" ry="32"/>'
                    . '<ellipse cx="150" cy="120" rx="95" ry="32" transform="rotate(60 150 120)"/>'
                    . '<ellipse cx="150" cy="120" rx="95" ry="32" transform="rotate(120 150 120)"/></g>'
                    . '<circle cx="150" cy="120" r="16" fill="' . $c . '"/>';
            case 'Fiksi':
                return '<circle cx="205" cy="85" r="38" fill="' . $c . '" opacity="0.9"/>'
                    . '<path d="M0 170 Q40 140 80 170 T160 170 T240 170 T320 170 V215 H0Z" fill="' . $c . '" opacity="0.35"/>'
                    . '<path d="M0 190 Q40 160 80 190 T160 190 T240 190 T320 190 V215 H0Z" fill="' . $c . '" opacity="0.25"/>';
            case 'Fantasi':
                $s = '<path d="M170 55a55 55 0 1 0 45 95a45 45 0 1 1 -45 -95z" fill="' . $c . '" opacity="0.95"/>';
                foreach ([[60, 60, 4], [95, 110, 3], [240, 70, 3], [260, 130, 4], [70, 170, 3], [210, 185, 3], [130, 45, 2]] as [$x, $y, $r]) {
                    $s .= '<circle cx="' . $x . '" cy="' . $y . '" r="' . $r . '" fill="#ffffff" opacity="0.9"/>';
                }
                return $s . '<path d="M110 200l12-28 12 28-28-17h32z" fill="#ffffff" opacity="0.5"/>';
            case 'Sejarah':
                $s = '<path d="M60 70h180l-20-24H80z" fill="' . $c . '" opacity="0.9"/>';
                foreach ([75, 115, 155, 195] as $x) {
                    $s .= '<rect x="' . $x . '" y="78" width="22" height="100" fill="' . $c . '" opacity="0.8"/>';
                }
                return $s . '<rect x="55" y="182" width="190" height="14" fill="' . $c . '" opacity="0.9"/>';
            case 'Bisnis':
                $s = '';
                foreach ([[60, 60], [105, 95], [150, 120], [195, 150]] as $i => [$x, $h]) {
                    $s .= '<rect x="' . $x . '" y="' . (200 - $h) . '" width="32" height="' . $h . '" fill="' . $c . '" opacity="' . (0.55 + $i * 0.12) . '"/>';
                }
                return $s . '<path d="M60 120L120 90L165 105L245 45" stroke="#ffffff" stroke-width="4" fill="none" opacity="0.9"/>'
                    . '<path d="M245 45h-22M245 45v22" stroke="#ffffff" stroke-width="4" fill="none" opacity="0.9"/>';
            case 'Anak-anak':
                $s = '';
                foreach ([[70, 80, 34], [150, 60, 22], [225, 95, 40], [110, 160, 28], [200, 175, 24], [260, 40, 14]] as $i => [$x, $y, $r]) {
                    $s .= '<circle cx="' . $x . '" cy="' . $y . '" r="' . $r . '" fill="' . $c . '" opacity="' . (0.5 + ($i % 3) * 0.2) . '"/>';
                }
                return $s;
            case 'Pengembangan Diri':
                $s = '<circle cx="150" cy="178" r="46" fill="' . $c . '" opacity="0.95"/>';
                for ($i = 0; $i < 9; $i++) {
                    $a = deg2rad(180 + $i * 22.5);
                    $s .= '<line x1="' . round(150 + cos($a) * 64, 1) . '" y1="' . round(178 + sin($a) * 64, 1)
                        . '" x2="' . round(150 + cos($a) * 102, 1) . '" y2="' . round(178 + sin($a) * 102, 1)
                        . '" stroke="' . $c . '" stroke-width="4" stroke-linecap="round" opacity="0.8"/>';
                }
                return $s;
            default:
                $s = '';
                for ($i = 0; $i < 6; $i++) {
                    $s .= '<rect x="' . (30 + $i * 45) . '" y="40" width="18" height="170" fill="' . $c . '" opacity="0.25" '
                        . 'transform="skewX(-15)"/>';
                }
                return $s;
        }
    }

    /** @return string[] */
    private function wrap(string $text, int $width, int $maxLines): array
    {
        $lines = [];
        $current = '';
        foreach (preg_split('/\s+/', trim($text)) ?: [] as $word) {
            $candidate = $current === '' ? $word : $current . ' ' . $word;
            if (mb_strlen($candidate) <= $width) {
                $current = $candidate;
                continue;
            }
            if ($current !== '') {
                $lines[] = $current;
            }
            $current = $word;
        }
        if ($current !== '') {
            $lines[] = $current;
        }

        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lines[$maxLines - 1] = rtrim($lines[$maxLines - 1], '.,') . '...';
        }

        return $lines;
    }

    private function e(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
