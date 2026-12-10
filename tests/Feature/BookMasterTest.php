<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Catatan: uji cover memakai UploadedFile::fake()->image() sehingga butuh ekstensi PHP GD.
 */
class BookMasterTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::forceCreate([
            'name' => ucfirst($role),
            'email' => $role . '@example.test',
            'password' => bcrypt('password'),
            'role' => $role,
        ]);
    }

    private function refs(): array
    {
        return [
            'author' => Author::forceCreate(['name' => 'Andrea Hirata']),
            'publisher' => Publisher::forceCreate(['name' => 'Bentang']),
            'category' => Category::forceCreate(['name' => 'Novel']),
        ];
    }

    private function makeBook(array $refs, array $attrs = []): Book
    {
        return Book::forceCreate($attrs + [
            'title' => 'Laskar Pelangi',
            'isbn' => null,
            'author_id' => $refs['author']->id,
            'publisher_id' => $refs['publisher']->id,
            'category_id' => $refs['category']->id,
            'description' => 'Kisah anak Belitung',
            'stock' => 3,
        ]);
    }

    private function bookPayload(array $refs, array $override = []): array
    {
        return $override + [
            'title' => 'Sang Pemimpi',
            'isbn' => '978-602-8811-00-0',
            'author_id' => $refs['author']->id,
            'publisher_id' => $refs['publisher']->id,
            'category_id' => $refs['category']->id,
            'description' => 'Lanjutan tetralogi',
            'stock' => 5,
        ];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('books.index'))->assertRedirect();
    }

    public function test_member_cannot_manage_books(): void
    {
        $this->actingAs($this->user('anggota'))->get(route('books.index'))->assertForbidden();
    }

    public function test_staff_can_create_book_with_cover_and_ebook(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $refs = $this->refs();

        $response = $this->actingAs($this->user('petugas'))->post(route('books.store'), $this->bookPayload($refs, [
            'cover' => UploadedFile::fake()->image('cover.jpg', 200, 300),
            'ebook' => UploadedFile::fake()->create('buku.pdf', 200, 'application/pdf'),
        ]));

        $book = Book::where('title', 'Sang Pemimpi')->firstOrFail();
        $response->assertRedirect(route('books.show', $book));
        $this->assertSame('9786028811000', $book->isbn); // tanda hubung dibuang
        Storage::disk('public')->assertExists($book->cover_path);
        Storage::disk('local')->assertExists($book->ebook_path);
    }

    public function test_isbn_must_be_valid_and_unique(): void
    {
        $refs = $this->refs();
        $this->makeBook($refs, ['isbn' => '9786028811000']);
        $staff = $this->user('admin');

        $this->actingAs($staff)->post(route('books.store'), $this->bookPayload($refs, ['isbn' => '12345']))
            ->assertSessionHasErrors('isbn');
        $this->actingAs($staff)->post(route('books.store'), $this->bookPayload($refs, ['isbn' => '978-602-8811-00-0']))
            ->assertSessionHasErrors('isbn');
    }

    public function test_update_replaces_cover_and_deletes_old_file(): void
    {
        Storage::fake('public');
        $refs = $this->refs();
        $old = UploadedFile::fake()->image('old.jpg')->store('covers', 'public');
        $book = $this->makeBook($refs, ['cover_path' => $old]);

        $this->actingAs($this->user('admin'))->put(route('books.update', $book), $this->bookPayload($refs, [
            'title' => 'Laskar Pelangi (Edisi 2)',
            'isbn' => null,
            'cover' => UploadedFile::fake()->image('new.jpg'),
        ]))->assertRedirect();

        $book->refresh();
        $this->assertSame('Laskar Pelangi (Edisi 2)', $book->title);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($book->cover_path);
    }

    public function test_search_ranks_title_over_author_over_description(): void
    {
        $refs = $this->refs();
        $byDesc = $this->makeBook($refs, ['title' => 'Kisah Anak', 'description' => 'tentang laut luas']);
        $byAuthor = $this->makeBook($refs, ['title' => 'Novel Lain', 'description' => 'x',
            'author_id' => Author::forceCreate(['name' => 'Laut Biru'])->id]);
        $byTitle = $this->makeBook($refs, ['title' => 'Laut Bercerita', 'description' => 'x']);
        $this->makeBook($refs, ['title' => 'Tidak Relevan', 'description' => 'x']);

        $response = $this->actingAs($this->user('petugas'))->get(route('books.index', ['q' => 'laut']));

        $titles = $response->viewData('books')->pluck('title')->all();
        $this->assertSame([$byTitle->title, $byAuthor->title, $byDesc->title], $titles);
    }

    public function test_search_filters_by_category_and_availability(): void
    {
        $refs = $this->refs();
        $other = Category::forceCreate(['name' => 'Sains']);
        $this->makeBook($refs, ['title' => 'Bumi A', 'stock' => 2]);
        $this->makeBook($refs, ['title' => 'Bumi B', 'stock' => 0]);
        $this->makeBook($refs, ['title' => 'Bumi C', 'stock' => 2, 'category_id' => $other->id]);

        $titles = $this->actingAs($this->user('petugas'))
            ->get(route('books.index', ['q' => 'bumi', 'category_id' => $refs['category']->id, 'available' => 1]))
            ->viewData('books')->pluck('title')->all();

        $this->assertSame(['Bumi A'], $titles);
    }

    public function test_empty_query_lists_all_books_alphabetically(): void
    {
        $refs = $this->refs();
        $this->makeBook($refs, ['title' => 'Zebra']);
        $this->makeBook($refs, ['title' => 'Apel']);

        $titles = $this->actingAs($this->user('petugas'))->get(route('books.index'))
            ->viewData('books')->pluck('title')->all();

        $this->assertSame(['Apel', 'Zebra'], $titles);
    }

    public function test_ebook_download_for_any_logged_in_user(): void
    {
        Storage::fake('local');
        $refs = $this->refs();
        $path = UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')->store('ebooks', 'local');
        $with = $this->makeBook($refs, ['ebook_path' => $path]);
        $without = $this->makeBook($refs, ['title' => 'Tanpa Ebook']);
        $member = $this->user('anggota');

        $this->actingAs($member)->get(route('books.ebook', $with))->assertOk();
        $this->actingAs($member)->get(route('books.ebook', $without))->assertNotFound();
    }

    public function test_clean_book_can_be_deleted(): void
    {
        $refs = $this->refs();
        $book = $this->makeBook($refs);
        $staff = $this->user('admin');

        $this->actingAs($staff)->delete(route('books.destroy', $book))->assertRedirect(route('books.index'));
        $this->assertModelMissing($book);
    }

    public function test_master_crud_and_delete_protection(): void
    {
        $refs = $this->refs();
        $staff = $this->user('admin');

        $this->actingAs($staff)->post(route('categories.store'), ['name' => 'Sains'])->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('categories', ['name' => 'Sains']);

        $this->actingAs($staff)->post(route('categories.store'), ['name' => 'Sains'])->assertSessionHasErrors('name');

        $id = Category::where('name', 'Sains')->value('id');
        $this->actingAs($staff)->put(route('categories.update', $id), ['name' => 'Sains Populer'])->assertRedirect();
        $this->assertDatabaseHas('categories', ['name' => 'Sains Populer']);

        // kategori yang dipakai buku tidak bisa dihapus
        $this->makeBook($refs);
        $this->actingAs($staff)->delete(route('categories.destroy', $refs['category']->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $refs['category']->id]);

        // yang tidak dipakai bisa dihapus
        $this->actingAs($staff)->delete(route('categories.destroy', $id))->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $id]);
    }

    public function test_authors_and_publishers_index_render_for_staff(): void
    {
        $this->refs();
        $staff = $this->user('petugas');

        $this->actingAs($staff)->get(route('authors.index'))->assertOk()->assertSee('Andrea Hirata');
        $this->actingAs($staff)->get(route('publishers.index'))->assertOk()->assertSee('Bentang');
    }
}
