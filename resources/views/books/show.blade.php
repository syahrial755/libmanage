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
        <dl class="row">
            <dt class="col-sm-3">Penulis</dt><dd class="col-sm-9">{{ $book->author?->name }}</dd>
            <dt class="col-sm-3">Penerbit</dt><dd class="col-sm-9">{{ $book->publisher?->name }}</dd>
            <dt class="col-sm-3">Kategori</dt><dd class="col-sm-9">{{ $book->category?->name }}</dd>
            <dt class="col-sm-3">ISBN</dt><dd class="col-sm-9">{{ $book->isbn ?: '-' }}</dd>
            <dt class="col-sm-3">Stok</dt><dd class="col-sm-9">{{ $book->stock }}</dd>
            <dt class="col-sm-3">Deskripsi</dt><dd class="col-sm-9">{{ $book->description ?: '-' }}</dd>
            <dt class="col-sm-3">E-book</dt>
            <dd class="col-sm-9">
                @if ($book->ebook_path)
                    <a href="{{ route('books.ebook', $book) }}">Unduh</a>
                @else
                    -
                @endif
            </dd>
        </dl>
        <a href="{{ route('books.edit', $book) }}" class="btn btn-primary">Ubah</a>
        <a href="{{ route('books.index') }}" class="btn btn-link">Kembali</a>
    </div>
</div>
@endsection
