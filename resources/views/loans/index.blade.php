@extends('layouts.app')

@section('title', 'Peminjaman')

@php
    $badge = [
        'dipinjam' => 'primary',
        'terlambat' => 'danger',
        'dikembalikan' => 'success',
    ];
@endphp

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Peminjaman</h1>
        <a href="{{ route('loans.create') }}" class="btn btn-primary btn-sm">+ Peminjaman baru</a>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-5">
            <input type="text" name="q" value="{{ $search }}" class="form-control"
                   placeholder="Cari nama atau kode anggota">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua status</option>
                @foreach (['aktif' => 'Belum dikembalikan', 'dipinjam' => 'Dipinjam', 'terlambat' => 'Terlambat', 'dikembalikan' => 'Dikembalikan'] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-outline-secondary w-100">Filter</button>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Anggota</th>
                        <th>Buku</th>
                        <th>Tgl pinjam</th>
                        <th>Jatuh tempo</th>
                        <th>Status</th>
                        <th>Denda</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($loans as $loan)
                        <tr>
                            <td>{{ $loan->id }}</td>
                            <td>
                                {{ $loan->member->user?->name ?? '-' }}
                                <div class="text-muted small">{{ $loan->member->member_code }}</div>
                            </td>
                            <td>{{ $loan->details->pluck('book.title')->join(', ') }}</td>
                            <td>{{ $loan->loan_date->format('d/m/Y') }}</td>
                            <td>{{ $loan->due_date->format('d/m/Y') }}</td>
                            <td>
                                <span class="badge text-bg-{{ $badge[$loan->status] ?? 'secondary' }}">
                                    {{ ucfirst($loan->status) }}
                                </span>
                            </td>
                            <td>
                                @if ($loan->fine)
                                    Rp{{ number_format((float) $loan->fine->amount, 0, ',', '.') }}
                                    <span class="badge text-bg-{{ $loan->fine->isPaid() ? 'success' : 'warning' }}">
                                        {{ $loan->fine->isPaid() ? 'Lunas' : 'Belum lunas' }}
                                    </span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('loans.show', $loan) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data peminjaman.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $loans->links('pagination::bootstrap-5') }}
    </div>
@endsection
