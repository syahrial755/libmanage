<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookRequest;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use App\Services\BookSearch\BookSearchService;
use App\Services\ReservationQueue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BookController extends Controller
{
    public function index(Request $request, BookSearchService $search)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'author_id' => ['nullable', 'integer'],
            'available' => ['nullable', 'boolean'],
        ]);

        return view('books.index', [
            'books' => $search->search($filters['q'] ?? null, $filters, 10),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'authors' => Author::orderBy('name')->get(['id', 'name']),
            'q' => $filters['q'] ?? '',
        ]);
    }

    public function create()
    {
        return view('books.create', $this->formData(new Book()));
    }

    public function store(BookRequest $request)
    {
        $book = new Book();
        $book->forceFill($this->payload($request))->save();

        return redirect()->route('books.show', $book)->with('success', 'Buku berhasil ditambahkan.');
    }

    public function show(Book $book)
    {
        $book->load(['author', 'category', 'publisher']);

        return view('books.show', compact('book'));
    }

    public function edit(Book $book)
    {
        return view('books.edit', $this->formData($book));
    }

    public function update(BookRequest $request, Book $book, ReservationQueue $queue)
    {
        $oldStock = (int) $book->stock;

        $book->forceFill($this->payload($request, $book))->save();

        // Stok bertambah: reservasi tertua di antrean langsung naik jadi "siap diambil".
        if ((int) $book->stock > $oldStock) {
            $queue->promote($book);
        }

        return redirect()->route('books.show', $book)->with('success', 'Buku berhasil diperbarui.');
    }

    public function destroy(Book $book)
    {
        $used = DB::table('loan_details')->where('book_id', $book->getKey())->exists()
            || DB::table('reservations')->where('book_id', $book->getKey())->exists();

        if ($used) {
            return back()->with('error', 'Buku tidak dapat dihapus karena sudah punya riwayat peminjaman/reservasi. Set stok 0 sebagai gantinya.');
        }

        $this->deleteFile('public', $book->cover_path);
        $this->deleteFile('local', $book->ebook_path);
        $book->delete();

        return redirect()->route('books.index')->with('success', 'Buku dihapus.');
    }

    /** Unduh e-book: semua pengguna yang sudah login (route di luar grup role). */
    public function ebook(Book $book)
    {
        abort_if(!$book->ebook_path || !Storage::disk('local')->exists($book->ebook_path), 404);

        $ext = pathinfo($book->ebook_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($book->ebook_path, Str::slug($book->title) . '.' . $ext);
    }

    private function formData(Book $book): array
    {
        return [
            'book' => $book,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'authors' => Author::orderBy('name')->get(['id', 'name']),
            'publishers' => Publisher::orderBy('name')->get(['id', 'name']),
        ];
    }

    /** Data siap simpan: kolom teks + path file (upload baru / hapus / pertahankan). */
    private function payload(BookRequest $request, ?Book $book = null): array
    {
        $data = $request->safe()->except(['cover', 'ebook', 'remove_cover', 'remove_ebook']);

        foreach (['cover' => ['public', 'covers'], 'ebook' => ['local', 'ebooks']] as $field => [$disk, $dir]) {
            $column = $field . '_path';
            $old = $book?->{$column};

            if ($request->hasFile($field)) {
                $data[$column] = $request->file($field)->store($dir, $disk);
                $this->deleteFile($disk, $old);
            } elseif ($request->boolean('remove_' . $field) && $old) {
                $this->deleteFile($disk, $old);
                $data[$column] = null;
            }
        }

        return $data;
    }

    private function deleteFile(string $disk, ?string $path): void
    {
        if ($path) {
            Storage::disk($disk)->delete($path);
        }
    }
}
