@extends('layouts.app')

@section('content')
<h1 class="h4 mb-3">{{ $item->exists ? 'Ubah' : 'Tambah' }} {{ $label }}</h1>


<form method="POST" action="{{ $item->exists ? route($routeBase . '.update', $item->id) : route($routeBase . '.store') }}" style="max-width: 480px">
    @csrf
    @if ($item->exists) @method('PUT') @endif

    <div class="mb-3">
        <label for="name" class="form-label">Nama</label>
        <input type="text" id="name" name="name" value="{{ old('name', $item->name) }}"
               class="form-control @error('name') is-invalid @enderror" required maxlength="120">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <button class="btn btn-primary">Simpan</button>
    <a href="{{ route($routeBase . '.index') }}" class="btn btn-link">Batal</a>
</form>
@endsection
