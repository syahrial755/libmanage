@extends('layouts.app')

@section('title', 'Pengajuan Pinjam')

@php
    $isStaff = auth()->user()->isStaff();
    $badge = ['menunggu' => 'warning text-dark', 'disetujui' => 'success', 'ditolak' => 'danger', 'dibatalkan' => 'secondary'];
    $label = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'];
@endphp

@section('content')
    <h1 class="h4 mb-3">{{ $isStaff ? 'Pengajuan pinjam' : 'Pengajuan pinjam saya' }}</h1>

    @if ($isStaff)
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-4">
                <select name="status" class="form-select">
                    @foreach ($label as $value => $text)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
        </form>
    @else
        <p class="text-muted small">Ajukan dari halaman buku. Stok baru berkurang setelah petugas menyetujui, lalu ambil bukunya di perpustakaan.</p>
    @endif

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Buku</th>
                        @if ($isStaff)<th>Anggota</th>@endif
                        <th>Diajukan</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $item)
                        <tr>
                            <td>
                                {{ $item->book->title }}
                                <div class="text-muted small">{{ $item->book->author?->name }} · stok {{ $item->book->stock }}</div>
                            </td>
                            @if ($isStaff)
                                <td>
                                    {{ $item->member->user?->name ?? '-' }}
                                    <div class="text-muted small">{{ $item->member->member_code }}</div>
                                </td>
                            @endif
                            <td>{{ $item->created_at->format('d/m/Y H:i') }}</td>
                            <td><span class="badge text-bg-{{ $badge[$item->status] ?? 'secondary' }}">{{ $label[$item->status] ?? $item->status }}</span></td>
                            <td class="small">
                                @if ($item->status === 'disetujui' && $item->loan_id)
                                    @if ($isStaff)
                                        <a href="{{ route('loans.show', $item->loan_id) }}">Lihat peminjaman</a>
                                    @else
                                        Silakan ambil bukunya di perpustakaan.
                                    @endif
                                @elseif (in_array($item->status, ['ditolak', 'dibatalkan'], true))
                                    {{ $item->note ?: '-' }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($item->status === 'menunggu')
                                    @if ($isStaff)
                                        <div class="d-flex gap-1 justify-content-end">
                                            <form method="POST" action="{{ route('loan-requests.approve', $item) }}">
                                                @csrf
                                                <button class="btn btn-success btn-sm">Setujui</button>
                                            </form>
                                            <form method="POST" action="{{ route('loan-requests.reject', $item) }}" class="d-flex gap-1">
                                                @csrf
                                                <input type="text" name="note" class="form-control form-control-sm" placeholder="Alasan (opsional)" maxlength="255">
                                                <button class="btn btn-outline-danger btn-sm">Tolak</button>
                                            </form>
                                        </div>
                                    @else
                                        <form method="POST" action="{{ route('loan-requests.destroy', $item) }}"
                                              onsubmit="return confirm('Batalkan pengajuan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm">Batalkan</button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $isStaff ? 6 : 5 }}" class="text-center text-muted py-4">Belum ada pengajuan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $requests->links('pagination::bootstrap-5') }}</div>
@endsection
