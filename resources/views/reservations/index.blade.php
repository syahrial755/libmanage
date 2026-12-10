@extends('layouts.app')

@section('title', 'Reservasi')

@php
    $isStaff = auth()->user()->isStaff();
    $badge = [
        'menunggu' => 'secondary',
        'siap_diambil' => 'success',
        'diambil' => 'primary',
        'kedaluwarsa' => 'dark',
        'dibatalkan' => 'light text-dark border',
    ];
    $label = [
        'menunggu' => 'Menunggu',
        'siap_diambil' => 'Siap diambil',
        'diambil' => 'Diambil',
        'kedaluwarsa' => 'Kedaluwarsa',
        'dibatalkan' => 'Dibatalkan',
    ];
@endphp

@section('content')
    <h1 class="h4 mb-3">{{ $isStaff ? 'Semua reservasi' : 'Reservasi saya' }}</h1>

    @if ($isStaff)
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-4">
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    @foreach ($label as $value => $text)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-secondary w-100">Filter</button>
            </div>
        </form>
    @endif

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Buku</th>
                        @if ($isStaff)
                            <th>Anggota</th>
                        @endif
                        <th>Dibuat</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reservations as $reservation)
                        <tr>
                            <td>
                                {{ $reservation->book->title }}
                                <div class="text-muted small">{{ $reservation->book->author?->name }}</div>
                            </td>
                            @if ($isStaff)
                                <td>
                                    {{ $reservation->member->user?->name ?? '-' }}
                                    <div class="text-muted small">{{ $reservation->member->member_code }}</div>
                                </td>
                            @endif
                            <td>{{ $reservation->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <span class="badge text-bg-{{ $badge[$reservation->status] ?? 'secondary' }}">
                                    {{ $label[$reservation->status] ?? $reservation->status }}
                                </span>
                            </td>
                            <td class="small">
                                @if ($reservation->status === 'menunggu')
                                    Antrean ke-{{ $reservation->queue_position }}
                                @elseif ($reservation->status === 'siap_diambil')
                                    Ambil sebelum {{ $reservation->expires_at->format('d/m/Y H:i') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-end">
                                @if (in_array($reservation->status, ['menunggu', 'siap_diambil'], true))
                                    <form method="POST" action="{{ route('reservations.destroy', $reservation) }}"
                                          onsubmit="return confirm('Batalkan reservasi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm">Batalkan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isStaff ? 6 : 5 }}" class="text-center text-muted py-4">Belum ada reservasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $reservations->links('pagination::bootstrap-5') }}
    </div>
@endsection
