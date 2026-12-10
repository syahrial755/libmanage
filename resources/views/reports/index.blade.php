@extends('layouts.app')

@section('title', 'Laporan')

@php
    $rp = fn ($v) => 'Rp'.number_format((float) $v, 0, ',', '.');
    $q = array_filter($query, fn ($v) => $v !== null && $v !== '');
@endphp

@push('styles')
    <style>
        @media print {
            nav, footer, .no-print { display: none !important; }
            body { background: #fff !important; }
            .card { box-shadow: none !important; break-inside: avoid; }
        }
    </style>
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0">Laporan</h1>
            <div class="text-muted">{{ $period->label() }}</div>
        </div>
        <button type="button" class="btn btn-outline-secondary btn-sm no-print" onclick="window.print()">Cetak</button>
    </div>

    {{-- Filter periode --}}
    <form method="GET" action="{{ route('reports.index') }}" class="card shadow-sm mb-4 no-print">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-3">
                <label for="periode" class="form-label small mb-1">Periode</label>
                <select name="periode" id="periode" class="form-select">
                    @foreach ($presets as $key => $name)
                        <option value="{{ $key }}" @selected($period->preset === $key)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3" data-custom>
                <label for="dari" class="form-label small mb-1">Dari</label>
                <input type="date" name="dari" id="dari" class="form-control" value="{{ $period->preset === 'custom' ? $period->startDate() : '' }}">
            </div>
            <div class="col-md-3" data-custom>
                <label for="sampai" class="form-label small mb-1">Sampai</label>
                <input type="date" name="sampai" id="sampai" class="form-control" value="{{ $period->preset === 'custom' ? $period->endDate() : '' }}">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">Tampilkan</button>
            </div>
        </div>
    </form>

    {{-- Ringkasan --}}
    <div class="row g-3 mb-4">
        @foreach ([
            ['Transaksi peminjaman', $loanTotal, null],
            ['Denda terbit', $rp($fines['total']), null],
            ['Denda lunas', $rp($fines['paid']), 'text-success'],
            ['Denda belum lunas', $rp($fines['unpaid']), $fines['unpaid'] > 0 ? 'text-danger' : null],
        ] as [$label, $value, $class])
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">{{ $label }}</div>
                        <div class="fs-4 fw-semibold {{ $class }}">{{ $value }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Grafik per bulan --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Transaksi peminjaman per bulan</div>
                <div class="card-body"><canvas id="loanChart" height="140" role="img" aria-label="Grafik peminjaman per bulan"></canvas></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Denda terbit per bulan (Rp)</div>
                <div class="card-body"><canvas id="fineChart" height="140" role="img" aria-label="Grafik denda per bulan"></canvas></div>
            </div>
        </div>
    </div>

    {{-- Buku terpopuler --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Buku terpopuler (10 teratas)</span>
            <a href="{{ route('reports.export', ['type' => 'buku'] + $q) }}" class="btn btn-sm btn-outline-success no-print">Unduh CSV</a>
        </div>
        @include('reports._ranking', [
            'rows' => $topBooks,
            'columns' => ['name' => 'Judul', 'category' => 'Kategori', 'loan_count' => 'Dipinjam'],
        ])
    </div>

    {{-- Anggota teraktif --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Anggota teraktif (10 teratas)</span>
            <a href="{{ route('reports.export', ['type' => 'anggota'] + $q) }}" class="btn btn-sm btn-outline-success no-print">Unduh CSV</a>
        </div>
        @include('reports._ranking', [
            'rows' => $topMembers,
            'columns' => ['name' => 'Anggota', 'loan_count' => 'Transaksi', 'book_count' => 'Buku'],
        ])
    </div>

    {{-- Denda --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Denda per bulan</span>
            <a href="{{ route('reports.export', ['type' => 'denda'] + $q) }}" class="btn btn-sm btn-outline-success no-print">Unduh CSV (rinci)</a>
        </div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead class="table-light">
                    <tr><th>Bulan</th><th class="text-end">Denda terbit</th></tr>
                </thead>
                <tbody>
                    @foreach ($labels as $i => $label)
                        <tr><td>{{ $label }}</td><td class="text-end">{{ $rp($fineValues[$i]) }}</td></tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light fw-semibold">
                    <tr>
                        <td>Total ({{ $fines['count'] }} denda, {{ $fines['days'] }} hari terlambat)</td>
                        <td class="text-end">{{ $rp($fines['total']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="card-footer bg-white small text-muted">
            Denda dihitung pada bulan buku dikembalikan. Peringkat buku dan anggota dihitung dari tanggal pinjam.
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        const labels = @json($labels);
        const opts = { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } };
        new Chart(document.getElementById('loanChart'), {
            type: 'bar',
            data: { labels, datasets: [{ data: @json($loanValues), backgroundColor: '#0d6efd' }] },
            options: { ...opts, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
        new Chart(document.getElementById('fineChart'), {
            type: 'bar',
            data: { labels, datasets: [{ data: @json($fineValues), backgroundColor: '#dc3545' }] },
            options: opts
        });

        // Tampilkan kolom tanggal hanya untuk rentang kustom.
        const select = document.getElementById('periode');
        const toggle = () => document.querySelectorAll('[data-custom]').forEach(
            el => el.classList.toggle('d-none', select.value !== 'custom')
        );
        select.addEventListener('change', toggle);
        toggle();
    </script>
@endpush
