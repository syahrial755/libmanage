@extends('layouts.app')

@section('content')
@php($isEdit = $member->exists)
<h1 class="h4 mb-3">{{ $isEdit ? 'Ubah Anggota ' . $member->member_code : 'Tambah Anggota' }}</h1>


<form method="POST" action="{{ $isEdit ? route('members.update', $member) : route('members.store') }}" style="max-width: 640px">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="mb-3">
        <label for="name" class="form-label">Nama</label>
        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}"
               class="form-control @error('name') is-invalid @enderror" required maxlength="120">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-7">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}"
                   class="form-control @error('email') is-invalid @enderror" required>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-5">
            <label for="phone" class="form-label">Telepon</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone', $member->phone) }}"
                   class="form-control @error('phone') is-invalid @enderror">
            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="mb-3">
        <label for="address" class="form-label">Alamat</label>
        <textarea id="address" name="address" rows="3" class="form-control @error('address') is-invalid @enderror">{{ old('address', $member->address) }}</textarea>
        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">{{ $isEdit ? 'Reset kata sandi (kosongkan jika tidak diubah)' : 'Kata sandi awal (kosongkan untuk dibuat otomatis)' }}</label>
        <input type="text" id="password" name="password" autocomplete="off"
               class="form-control @error('password') is-invalid @enderror" minlength="8">
        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label for="status" class="form-label">Status</label>
        @php($currentStatus = old('status', $member->status ?? 'aktif'))
        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror">
            <option value="aktif" @selected($currentStatus === 'aktif')>Aktif (boleh login dan meminjam)</option>
            <option value="nonaktif" @selected($currentStatus === 'nonaktif')>Nonaktif</option>
        </select>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <button class="btn btn-primary">Simpan</button>
    <a href="{{ $isEdit ? route('members.show', $member) : route('members.index') }}" class="btn btn-link">Batal</a>
</form>
@endsection
