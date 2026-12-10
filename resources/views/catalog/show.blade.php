@extends('layouts.app')

@section('content')

<div class="row g-4">
    <div class="col-md-3">
        @if ($book->cover_path)
            <img src="{{ Storage::disk('public')->url($book->cover_path) }}" alt="Cover {{ $book->title }}" class="img-fluid rounded">
        @else
            <div class="border rounded p-5 text-center text-muted">Tanpa cover</div>
        @endif
    </div>
    <div class="col-md-9">
        <h1 class="h4">{{ $book->title }}</h1>
        <p class="text-muted">{{ $book->author?->name }} &middot; {{ $book->publisher?->name }}</p>

        <p>
            <span class="badge text-bg-info">{{ $book->category?->name }}</span>
            <span class="badge {{ $book->stock > 0 ? 'text-bg-success' : 'text-bg-secondary' }}">
                {{ $book->stock > 0 ? 'Tersedia (' . $book->stock . ')' : 'Stok habis' }}
            </span>
        </p>

        <p>{{ $book->description ?: 'Belum ada deskripsi.' }}</p>
        <p class="small text-muted">ISBN: {{ $book->isbn ?: '-' }}</p>

        <div class="d-flex gap-2 align-items-center">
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
