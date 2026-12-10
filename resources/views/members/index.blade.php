@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Anggota Perpustakaan</h1>
    <a href="{{ route('members.create') }}" class="btn btn-primary">Tambah Anggota</a>
</div>


<form method="GET" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama, email, kode, atau telepon">
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">Semua status</option>
            <option value="active" @selected($status === 'active')>Aktif</option>
            <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-outline-secondary">Cari</button></div>
</form>

<div class="table-responsive">
    <table class="table table-striped align-middle">
        <thead>
            <tr><th>Kode</th><th>Nama</th><th>Email</th><th>Telepon</th><th class="text-end">Pinjaman aktif</th><th>Status</th><th class="text-end">Aksi</th></tr>
        </thead>
        <tbody>
        @forelse ($members as $member)
            <tr>
                <td>{{ $member->member_code }}</td>
                <td><a href="{{ route('members.show', $member) }}">{{ $member->user_name }}</a></td>
                <td>{{ $member->user_email }}</td>
                <td>{{ $member->phone ?: '-' }}</td>
                <td class="text-end">{{ $member->active_loans }}</td>
                <td>
                    <span class="badge {{ $member->status === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' }}">
                        {{ $member->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </td>
                <td class="text-end">
                    <a href="{{ route('members.edit', $member) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                    <form method="POST" action="{{ route('members.toggle', $member) }}" class="d-inline">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm btn-outline-secondary">{{ $member->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                    <form method="POST" action="{{ route('members.destroy', $member) }}" class="d-inline"
                          onsubmit="return confirm('Hapus anggota ini?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted">Tidak ada anggota yang cocok.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $members->links() }}
@endsection
