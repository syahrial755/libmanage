@extends('layouts.app')

@section('title', $book->title)

@push('styles')
    @include('catalog._styles')
@endpush

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0 small">
        <li class="breadcrumb-item"><a href="{{ route('catalog.index') }}">Katalog</a></li>
        @if ($book->category)
            <li class="breadcrumb-item"><a href="{{ route('catalog.index', ['category_id' => $book->category_id]) }}">{{ $book->category->name }}</a></li>
        @endif
        <li class="breadcrumb-item active" aria-current="page">{{ $book->title }}</li>
    </ol>
</nav>

<div class="row g-4">
    <div class="col-8 col-sm-6 col-md-4 col-lg-3">
        <div class="detail-cover">
            @if ($book->cover_path)
                <img src="{{ Storage::disk('public')->url($book->cover_path) }}" alt="Cover {{ $book->title }}">
            @else
                <div class="book-cover-empty">Tanpa cover</div>
            @endif
        </div>
    </div>

    <div class="col-md-8 col-lg-9">
        <div class="d-flex flex-wrap gap-2 mb-2">
            @if ($book->category)
                <span class="badge text-bg-primary">{{ $book->category->name }}</span>
            @endif
            <span class="badge {{ $book->stock > 0 ? 'text-bg-success' : 'text-bg-secondary' }}">
                {{ $book->stock > 0 ? 'Tersedia (' . $book->stock . ')' : 'Stok habis' }}
            </span>
        </div>

        <h1 class="h2 detail-title mb-1">{{ $book->title }}</h1>
        <p class="detail-author">oleh {{ $book->author?->name ?? '-' }}</p>

        <dl class="row detail-meta mb-4">
            <dt class="col-sm-3">Penerbit</dt><dd class="col-sm-9">{{ $book->publisher?->name ?? '-' }}</dd>
            <dt class="col-sm-3">Tahun terbit</dt><dd class="col-sm-9">{{ $book->year ?: '-' }}</dd>
            <dt class="col-sm-3">ISBN</dt><dd class="col-sm-9">{{ $book->isbn ?: '-' }}</dd>
        </dl>

        <h2 class="h6 text-uppercase text-muted">Tentang buku</h2>
        <p class="mb-4">{{ $book->description ?: 'Belum ada deskripsi.' }}</p>

        <div class="d-flex flex-wrap gap-2 align-items-center">
            @if ($canRequestLoan ?? false)
                <form method="POST" action="{{ route('loan-requests.store') }}">
                    @csrf
                    <input type="hidden" name="book_id" value="{{ $book->id }}">
                    <button class="btn btn-success">Ajukan pinjam</button>
                </form>
            @endif
            @if ($canReserve)
                <form method="POST" action="{{ route('reservations.store') }}">
                    @csrf
                    <input type="hidden" name="book_id" value="{{ $book->id }}">
                    <button class="btn btn-primary">Reservasi buku ini</button>
                </form>
            @endif
            @if ($book->ebook_path && Route::has('books.ebook'))
                <a href="{{ route('books.ebook', $book) }}" class="btn btn-outline-primary">Unduh e-book</a>
            @endif
            <a href="{{ route('catalog.index') }}" class="btn btn-link">Kembali ke katalog</a>
        </div>
    </div>
</div>
@endsection
