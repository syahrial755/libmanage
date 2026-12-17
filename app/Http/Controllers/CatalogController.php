<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Services\BookSearch\BookSearchService;
use App\Services\Recommendation\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class CatalogController extends Controller
{
    public function index(Request $request, BookSearchService $search, RecommendationService $recommendations)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'available' => ['nullable', 'boolean'],
        ]);
        $q = trim((string) ($filters['q'] ?? ''));
        $isFiltered = $q !== '' || !empty($filters['category_id']) || !empty($filters['available']);

        // Rekomendasi hanya untuk anggota, di halaman 1 tanpa pencarian/filter.
        $recommended = collect();
        if (!$isFiltered && (int) $request->query('page', 1) === 1 && $request->user()->isAnggota()) {
            $recommended = $recommendations->forUser($request->user(), 6);
        }

        return view('catalog.index', [
            'books' => $search->search($q, $filters, 12),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'recommended' => $recommended,
            'q' => $q,
        ]);
    }

    public function show(Request $request, Book $book)
    {
        $book->load(['author', 'category', 'publisher']);

        // Tombol reservasi (kontrak anggota 4: POST reservations.store dengan book_id) untuk anggota
        // saat stok habis. Longgarkan syarat stok di sini jika kelompok ingin reservasi buku yang masih ada.
        $canReserve = $request->user()->isAnggota() && $book->stock <= 0 && Route::has('reservations.store');

        // Tombol ajukan pinjam: anggota, stok masih ada.
        $canRequestLoan = $request->user()->isAnggota() && $book->stock > 0 && Route::has('loan-requests.store');

        return view('catalog.show', compact('book', 'canReserve', 'canRequestLoan'));
    }
}
