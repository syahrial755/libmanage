<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use App\Services\Cover\CoverFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FetchBookCoversTest extends TestCase
{
    use RefreshDatabase;

    /** Gambar PNG valid 200x300 (cukup besar untuk lolos validasi). */
    private function png(): string
    {
        $im = imagecreatetruecolor(200, 300);
        for ($i = 0; $i < 300; $i += 3) {
            imageline($im, 0, $i, 199, $i, imagecolorallocate($im, $i % 255, ($i * 7) % 255, ($i * 13) % 255));
        }
        ob_start();
        imagepng($im, null, 0);

        return ob_get_clean();
    }

    private function book(string $title, string $author, ?string $cover = null, ?string $isbn = null): Book
    {
        return Book::create([
            'title' => $title,
            'isbn' => $isbn,
            'category_id' => Category::firstOrCreate(['slug' => 'fiksi'], ['name' => 'Fiksi'])->id,
            'author_id' => Author::firstOrCreate(['name' => $author])->id,
            'publisher_id' => Publisher::firstOrCreate(['name' => 'Penerbit Uji'])->id,
            'year' => 2000,
            'stock' => 1,
            'price' => 1000,
            'cover_path' => $cover,
        ]);
    }

    public function test_fungsi_murni(): void
    {
        $this->assertTrue(CoverFetcher::titleMatches('Clean Code: A Handbook of Agile Software Craftsmanship', 'Clean Code'));
        $this->assertTrue(CoverFetcher::titleMatches("Harry Potter and the Philosopher's Stone", "Harry Potter and the Philosopher’s Stone"));
        $this->assertFalse(CoverFetcher::titleMatches('Bumi', 'Matahari'));
        $this->assertSame(
            'https://books.google.com/books/content?id=X&printsec=frontcover&img=1&zoom=0&source=gbs_api',
            CoverFetcher::upgradeGoogleThumbnail('http://books.google.com/books/content?id=X&printsec=frontcover&img=1&zoom=1&edge=curl&source=gbs_api')
        );
        $this->assertSame('9780132350884', CoverFetcher::pickIsbn13([
            ['type' => 'ISBN_10', 'identifier' => '0132350882'],
            ['type' => 'ISBN_13', 'identifier' => '9780132350884'],
        ]));
        $this->assertNull(CoverFetcher::validateImage('bukan gambar'));
        $this->assertSame('png', CoverFetcher::validateImage($this->png())['ext']);
    }

    public function test_cover_contoh_diganti_cover_asli_dan_isbn_dilengkapi(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('covers/seed-1.svg', '<svg/>');
        $book = $this->book('Laskar Pelangi', 'Andrea Hirata', 'covers/seed-1.svg');

        Http::fake([
            'www.googleapis.com/*' => Http::response(['items' => [[
                'volumeInfo' => [
                    'title' => 'Laskar Pelangi',
                    'imageLinks' => ['thumbnail' => 'http://books.google.com/x?zoom=1&edge=curl'],
                    'industryIdentifiers' => [['type' => 'ISBN_13', 'identifier' => '9789793062792']],
                ],
            ]]]),
            'books.google.com/*' => Http::response($this->png(), 200, ['Content-Type' => 'image/png']),
            '*' => Http::response('', 404),
        ]);

        $this->artisan('books:fetch-covers')->assertSuccessful();

        $book->refresh();
        $this->assertSame('covers/web-' . $book->id . '.png', $book->cover_path);
        $this->assertSame('9789793062792', $book->isbn);
        Storage::disk('public')->assertExists($book->cover_path);
        Storage::disk('public')->assertMissing('covers/seed-1.svg');
    }

    public function test_cover_manual_tidak_ditimpa(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('covers/abc.jpg', 'manual');
        $book = $this->book('Laskar Pelangi', 'Andrea Hirata', 'covers/abc.jpg');

        Http::fake();

        $this->artisan('books:fetch-covers')->assertSuccessful();

        $this->assertSame('covers/abc.jpg', $book->fresh()->cover_path);
        Http::assertNothingSent();
    }

    public function test_gagal_unduh_mempertahankan_cover_contoh(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('covers/seed-1.svg', '<svg/>');
        $book = $this->book('Judul Tidak Ada', 'Penulis X', 'covers/seed-1.svg');

        Http::fake(['*' => Http::response('', 404)]);

        $this->artisan('books:fetch-covers', ['--sleep' => 0])->assertSuccessful();

        $this->assertSame('covers/seed-1.svg', $book->fresh()->cover_path);
        Storage::disk('public')->assertExists('covers/seed-1.svg');
    }
}
