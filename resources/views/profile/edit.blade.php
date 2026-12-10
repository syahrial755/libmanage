@extends('layouts.app')

@section('content')
<h1 class="h4 mb-3">Ubah Profil</h1>


<form method="POST" action="{{ route('profile.update') }}" style="max-width: 560px">
    @csrf @method('PUT')

    <div class="mb-3">
        <label for="name" class="form-label">Nama</label>
        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    @if ($member)
        <div class="mb-3">
            <label for="phone" class="form-label">Telepon</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone', $member->phone) }}" class="form-control @error('phone') is-invalid @enderror">
            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="mb-3">
            <label for="address" class="form-label">Alamat</label>
            <textarea id="address" name="address" rows="3" class="form-control @error('address') is-invalid @enderror">{{ old('address', $member->address) }}</textarea>
            @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    @endif

    <hr>
    <p class="text-muted small">Isi bagian ini hanya jika ingin mengganti kata sandi.</p>
    <div class="mb-3">
        <label for="current_password" class="form-label">Kata sandi saat ini</label>
        <input type="password" id="current_password" name="current_password" autocomplete="current-password" class="form-control @error('current_password') is-invalid @enderror">
        @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="password" class="form-label">Kata sandi baru</label>
            <input type="password" id="password" name="password" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" minlength="8">
            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label for="password_confirmation" class="form-label">Ulangi kata sandi baru</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="form-control">
        </div>
    </div>

    <button class="btn btn-primary">Simpan</button>
    <a href="{{ route('profile.show') }}" class="btn btn-link">Batal</a>
</form>
@endsection
