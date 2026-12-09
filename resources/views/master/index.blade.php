@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ $label }}</h1>
    <a href="{{ route($routeBase . '.create') }}" class="btn btn-primary">Tambah {{ $label }}</a>
</div>


<form method="GET" class="row g-2 mb-3">
    <div class="col-sm-6 col-md-4">
        <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama {{ strtolower($label) }}">
    </div>
    <div class="col-auto"><button class="btn btn-outline-secondary">Cari</button></div>
</form>

<div class="table-responsive">
    <table class="table table-striped align-middle">
        <thead>
            <tr><th>Nama</th><th class="text-end">Jumlah buku</th><th class="text-end">Aksi</th></tr>
        </thead>
        <tbody>
        @forelse ($items as $item)
            <tr>
                <td>{{ $item->name }}</td>
                <td class="text-end">{{ $item->books_count }}</td>
                <td class="text-end">
                    <a href="{{ route($routeBase . '.edit', $item->id) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                    <form method="POST" action="{{ route($routeBase . '.destroy', $item->id) }}" class="d-inline"
                          onsubmit="return confirm('Hapus {{ strtolower($label) }} ini?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="3" class="text-center text-muted">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $items->links() }}
@endsection
