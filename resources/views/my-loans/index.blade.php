@extends('layouts.app')

@section('title', 'Pinjaman Saya')

@php
    $badge = ['dipinjam' => 'primary', 'terlambat' => 'danger', 'dikembalikan' => 'success'];
@endphp

@section('content')
    <h1 class="h4 mb-3">Pinjaman saya</h1>

    @if (! $member)
        <div class="alert alert-warning">Profil anggota Anda belum tersedia. Hubungi petugas perpustakaan.</div>
    @else
        @php $unpaid = $member->loans()->whereHas('fine', fn ($q) => $q->where('status', 'belum_lunas'))->exists(); @endphp

        @if ($unpaid)
            <div class="alert alert-warning">
                Anda memiliki denda yang belum lunas. Peminjaman baru tidak dapat dilakukan sebelum denda dilunasi di petugas.
            </div>
        @endif

        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Buku</th>
                            <th>Tgl pinjam</th>
                            <th>Jatuh tempo</th>
                            <th>Dikembalikan</th>
                            <th>Status</th>
                            <th>Denda</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($loans as $loan)
                            <tr>
                                <td>{{ $loan->details->pluck('book.title')->join(', ') }}</td>
                                <td>{{ $loan->loan_date->format('d/m/Y') }}</td>
                                <td>{{ $loan->due_date->format('d/m/Y') }}</td>
                                <td>{{ $loan->returned_at?->format('d/m/Y') ?? '-' }}</td>
                                <td><span class="badge text-bg-{{ $badge[$loan->status] ?? 'secondary' }}">{{ ucfirst($loan->status) }}</span></td>
                                <td>
                                    @if ($loan->fine)
                                        Rp{{ number_format((float) $loan->fine->amount, 0, ',', '.') }}
                                        ({{ $loan->fine->isPaid() ? 'lunas' : 'belum lunas' }})
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Anda belum pernah meminjam buku.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            {{ $loans->links('pagination::bootstrap-5') }}
        </div>
    @endif
@endsection
