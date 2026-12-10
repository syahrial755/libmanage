@extends('layouts.app')

@section('title', 'Detail Peminjaman')

@php
    $badge = ['dipinjam' => 'primary', 'terlambat' => 'danger', 'dikembalikan' => 'success'];
    $isActive = $loan->returned_at === null;
    $isOverdue = $isActive && $loan->due_date->lt(now()->startOfDay());
    $estimate = $isOverdue ? \App\Services\FineCalculator::fromConfig()->calculate($loan->due_date, now()) : null;
@endphp

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Peminjaman #{{ $loan->id }}</h1>
        <a href="{{ route('loans.index') }}" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Anggota</dt>
                <dd class="col-sm-9">{{ $loan->member->user?->name ?? '-' }} ({{ $loan->member->member_code }})</dd>

                <dt class="col-sm-3">Petugas</dt>
                <dd class="col-sm-9">{{ $loan->officer?->name ?? '-' }}</dd>

                <dt class="col-sm-3">Tanggal pinjam</dt>
                <dd class="col-sm-9">{{ $loan->loan_date->format('d/m/Y') }}</dd>

                <dt class="col-sm-3">Jatuh tempo</dt>
                <dd class="col-sm-9">{{ $loan->due_date->format('d/m/Y') }}</dd>

                <dt class="col-sm-3">Dikembalikan</dt>
                <dd class="col-sm-9">{{ $loan->returned_at?->format('d/m/Y') ?? '-' }}</dd>

                <dt class="col-sm-3">Status</dt>
                <dd class="col-sm-9">
                    <span class="badge text-bg-{{ $badge[$loan->status] ?? 'secondary' }}">{{ ucfirst($loan->status) }}</span>
                </dd>
            </dl>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-header">Buku yang dipinjam</div>
        <ul class="list-group list-group-flush">
            @foreach ($loan->details as $detail)
                <li class="list-group-item d-flex justify-content-between">
                    <span>{{ $detail->book->title }} <span class="text-muted">- {{ $detail->book->author?->name }}</span></span>
                    <span class="text-muted small">
                        {{ $detail->returned_at ? 'Kembali ' . $detail->returned_at->format('d/m/Y') : 'Belum kembali' }}
                    </span>
                </li>
            @endforeach
        </ul>
    </div>

    @if ($loan->fine)
        <div class="alert alert-warning d-flex justify-content-between align-items-center">
            <div>
                Terlambat <strong>{{ $loan->fine->days_late }}</strong> hari. Denda:
                <strong>Rp{{ number_format((float) $loan->fine->amount, 0, ',', '.') }}</strong>
                ({{ $loan->fine->isPaid() ? 'lunas' : 'belum lunas' }})
            </div>
            @unless ($loan->fine->isPaid())
                <form method="POST" action="{{ route('fines.pay', $loan->fine) }}">
                    @csrf
                    <button class="btn btn-warning btn-sm">Tandai lunas</button>
                </form>
            @endunless
        </div>
    @endif

    @if ($isActive)
        @if ($estimate)
            <div class="alert alert-danger">
                Sudah terlambat {{ $estimate['days_late'] }} hari. Perkiraan denda jika dikembalikan hari ini:
                Rp{{ number_format($estimate['amount'], 0, ',', '.') }}.
            </div>
        @endif

        <form method="POST" action="{{ route('loans.return', $loan) }}"
              onsubmit="return confirm('Proses pengembalian semua buku pada peminjaman ini?')">
            @csrf
            <button class="btn btn-success">Proses pengembalian</button>
        </form>
    @endif
@endsection
