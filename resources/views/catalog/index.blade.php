@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Katalog Buku</h1>
    <a href="{{ route('profile.show') }}" class="btn btn-outline-secondary btn-sm">Profil saya</a>
</div>


<form method="GET" class="row g-2 mb-4">
    <div class="col-md-5">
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
    <div class="col-md-2 d-flex align-items-center">
        <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="available" value="1" id="available" @checked(request('available'))>
            <label class="form-check-label" for="available">Tersedia saja</label>
        </div>
    </div>
    <div class="col-auto"><button class="btn btn-primary">Cari</button></div>
</form>

@if ($recommended->isNotEmpty())
    <section class="mb-4">
        <h2 class="h5">Rekomendasi untuk Anda</h2>
        <div class="row g-3">
            @foreach ($recommended as $book)
                @include('catalog._card', ['book' => $book, 'reason' => $book->recommendation_reason])
            @endforeach
        </div>
    </section>
    <h2 class="h5">Semua buku</h2>
@endif

<div class="row g-3">
    @forelse ($books as $book)
        @include('catalog._card', ['book' => $book])
    @empty
        <p class="text-muted">Tidak ada buku yang cocok.</p>
    @endforelse
</div>

<div class="mt-3">{{ $books->links() }}</div>
@endsection
