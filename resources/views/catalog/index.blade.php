@extends('layouts.app')

@section('title', 'Katalog Buku')

@section('content')
@php
    $activeCategory = (int) request('category_id');
    $baseParams = array_filter([
        'q' => $q !== '' ? $q : null,
        'available' => request('available') ? 1 : null,
    ]);
@endphp

<section class="lib-hero mb-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h1 class="h3 lib-hero-title">Katalog Buku</h1>
            <p class="lib-hero-sub mb-0">{{ number_format($books->total(), 0, ',', '.') }} buku ditemukan. Cari bacaan berikutnya di perpustakaan.</p>
        </div>
        <a href="{{ route('profile.show') }}" class="btn btn-outline-light btn-sm">Profil saya</a>
    </div>

    <form method="GET" class="lib-search mt-3">
        @if ($activeCategory)
            <input type="hidden" name="category_id" value="{{ $activeCategory }}">
        @endif
        <div class="input-group input-group-lg">
            <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Cari judul, penulis, atau deskripsi">
            <button class="btn btn-warning px-4 fw-semibold">Cari</button>
        </div>
        <div class="form-check form-switch mt-2">
            <input class="form-check-input" type="checkbox" role="switch" name="available" value="1" id="available"
                   @checked(request('available')) onchange="this.form.submit()">
            <label class="form-check-label" for="available">Tersedia saja</label>
        </div>
    </form>
</section>

<div class="lib-chips mb-4">
    <a class="lib-chip {{ $activeCategory === 0 ? 'active' : '' }}" href="{{ route('catalog.index', $baseParams) }}">Semua</a>
    @foreach ($categories as $category)
        <a class="lib-chip {{ $activeCategory === $category->id ? 'active' : '' }}"
           href="{{ route('catalog.index', $baseParams + ['category_id' => $category->id]) }}">{{ $category->name }}</a>
    @endforeach
</div>

@if (count($recommended) > 0)
    <section class="mb-5">
        <h2 class="h5 lib-section-title mb-3">Rekomendasi untuk Anda</h2>
        <div class="row g-3">
            @foreach ($recommended as $book)
                @include('catalog._card', ['book' => $book, 'reason' => $book->recommendation_reason])
            @endforeach
        </div>
    </section>
    <h2 class="h5 lib-section-title mb-3">Semua buku</h2>
@endif

<div class="row g-3">
    @forelse ($books as $book)
        @include('catalog._card', ['book' => $book])
    @empty
        <div class="col-12">
            <div class="text-center text-muted py-5 bg-white rounded-3 border">
                <p class="h5 mb-1">Tidak ada buku yang cocok.</p>
                <p class="mb-0">Coba kata kunci lain atau pilih kategori yang berbeda.</p>
            </div>
        </div>
    @endforelse
</div>

<div class="mt-4">{{ $books->links() }}</div>
@endsection
