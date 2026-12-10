@extends('layouts.app')

@section('content')

@if (session('generated_password'))
    <div class="alert alert-warning">
        Kata sandi awal dibuat otomatis: <strong class="user-select-all">{{ session('generated_password') }}</strong>.
        Catat sekarang dan berikan ke anggota; kata sandi ini tidak ditampilkan lagi.
    </div>
@endif

<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <h1 class="h4 mb-1">{{ $user->name }}</h1>
        <span class="text-muted">{{ $member->member_code }}</span>
        <span class="badge {{ $member->status === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' }} ms-2">{{ $member->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}</span>
    </div>
    <a href="{{ route('members.edit', $member) }}" class="btn btn-primary">Ubah</a>
</div>

<dl class="row">
    <dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ $user->email }}</dd>
    <dt class="col-sm-3">Telepon</dt><dd class="col-sm-9">{{ $member->phone ?: '-' }}</dd>
    <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9">{{ $member->address ?: '-' }}</dd>
    <dt class="col-sm-3">Total peminjaman</dt><dd class="col-sm-9">{{ $stats['total'] }}</dd>
    <dt class="col-sm-3">Sedang dipinjam</dt><dd class="col-sm-9">{{ $stats['active'] }}</dd>
</dl>

<h2 class="h5">Peminjaman terakhir</h2>
<div class="table-responsive">
    <table class="table table-sm align-middle">
        <thead><tr><th>#</th><th>Dibuat</th><th>Buku</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($loans as $loan)
            <tr>
                <td>
                    @if (Route::has('loans.show')) <a href="{{ route('loans.show', $loan->id) }}">{{ $loan->id }}</a>
                    @else {{ $loan->id }} @endif
                </td>
                <td>{{ \Illuminate\Support\Carbon::parse($loan->created_at)->format('d M Y') }}</td>
                <td>{{ ($titles[$loan->id] ?? collect())->pluck('title')->join(', ') }}</td>
                <td>
                    @if ($loan->returned_at)
                        <span class="badge text-bg-secondary">Dikembalikan {{ \Illuminate\Support\Carbon::parse($loan->returned_at)->format('d M Y') }}</span>
                    @else
                        <span class="badge text-bg-warning">Dipinjam</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted">Belum ada peminjaman.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<a href="{{ route('members.index') }}" class="btn btn-link px-0">Kembali ke daftar</a>
@endsection
