@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Data Buku</h1>
    <a href="{{ route('books.create') }}" class="btn btn-primary">Tambah Buku</a>
</div>


<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4">
        <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Cari judul, penulis, atau deskripsi">
    </div>
    <div class="col-md-3">
        <select name="category_id" class="form-select">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <select name="author_id" class="form-select">
            <option value="">Semua penulis</option>
            @foreach ($authors as $author)
                <option value="{{ $author->id }}" @selected(request('author_id') == $author->id)>{{ $author->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 d-flex align-items-center gap-2">
        <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="available" value="1" id="available" @checked(request('available'))>
            <label class="form-check-label" for="available">Stok ada</label>
        </div>
        <button class="btn btn-outline-secondary ms-auto">Cari</button>
    </div>
</form>

<div class="table-responsive">
    <table class="table table-striped align-middle">
        <thead>
            <tr>
                <th style="width:64px">Cover</th><th>Judul</th><th>Penulis</th><th>Kategori</th>
                <th class="text-end">Stok</th>
                @if ($q !== '') <th class="text-end">Skor</th> @endif
                <th class="text-end">Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($books as $book)
            <tr>
                <td>
                    @if ($book->cover_path)
                        <img src="{{ Storage::disk('public')->url($book->cover_path) }}" alt="" class="img-thumbnail" style="max-height:56px">
                    @endif
                </td>
                <td><a href="{{ route('books.show', $book) }}">{{ $book->title }}</a></td>
                <td>{{ $book->author?->name }}</td>
                <td>{{ $book->category?->name }}</td>
                <td class="text-end">
                    <span class="badge {{ $book->stock > 0 ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $book->stock }}</span>
                </td>
                @if ($q !== '') <td class="text-end">{{ $book->relevance ?? '' }}</td> @endif
                <td class="text-end">
                    <a href="{{ route('books.edit', $book) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                    <form method="POST" action="{{ route('books.destroy', $book) }}" class="d-inline"
                          onsubmit="return confirm('Hapus buku ini?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted">Tidak ada buku yang cocok.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $books->links() }}
@endsection
