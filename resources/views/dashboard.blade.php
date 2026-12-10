@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $rp = fn ($v) => 'Rp'.number_format((float) $v, 0, ',', '.');
@endphp

@section('content')
    <h1 class="h3 mb-1">Halo, {{ auth()->user()->name }}</h1>
    <p class="text-muted mb-4">
        Anda masuk sebagai <strong>{{ ucfirst(auth()->user()->role) }}</strong>.
    </p>

    @if ($mode === 'staff')
        {{-- Angka ringkas --}}
        <div class="row g-3 mb-4">
            @php
                $cards = [
                    ['Judul buku', $overview['titles'], null],
                    ['Stok habis', $overview['out_of_stock'], $overview['out_of_stock'] > 0 ? 'text-warning' : null],
                    ['Anggota aktif', $overview['active_members'], null],
                    ['Peminjaman aktif', $overview['active_loans'], null],
                    ['Terlambat', $overview['overdue_loans'], $overview['overdue_loans'] > 0 ? 'text-danger' : null],
                    ['Denda belum lunas', $overview['unpaid_fines'].' ('.$rp($overview['unpaid_fine_total']).')', $overview['unpaid_fines'] > 0 ? 'text-danger' : null],
                    ['Reservasi terbuka', $overview['open_reservations'], null],
                ];
            @endphp
            @foreach ($cards as [$label, $value, $class])
                <div class="col-6 col-lg-3">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <div class="text-muted small">{{ $label }}</div>
                            <div class="fs-3 fw-semibold {{ $class }}">{{ $value }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-7">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">Peminjaman 6 bulan terakhir</div>
                    <div class="card-body">
                        <canvas id="trendChart" height="140" aria-label="Grafik peminjaman per bulan" role="img"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">Perlu perhatian: terlambat</div>
                    <ul class="list-group list-group-flush">
                        @forelse ($overdue as $row)
                            <li class="list-group-item d-flex justify-content-between align-items-start">
                                <div>
                                    @if (Route::has('loans.show'))
                                        <a href="{{ route('loans.show', $row['loan_id']) }}" class="fw-semibold text-decoration-none">{{ $row['name'] }}</a>
                                    @else
                                        <span class="fw-semibold">{{ $row['name'] }}</span>
                                    @endif
                                    <div class="small text-muted">{{ $row['member_code'] }} &middot; jatuh tempo {{ $row['due_date'] }}</div>
                                </div>
                                <span class="badge text-bg-danger">{{ $row['days_late'] }} hari</span>
                            </li>
                        @empty
                            <li class="list-group-item text-muted">Tidak ada peminjaman terlambat.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h5 mb-0">Sorotan {{ $month->label() }}</h2>
            @if (Route::has('reports.index'))
                <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-primary">Laporan lengkap</a>
            @endif
        </div>
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">Buku terpopuler</div>
                    @include('reports._ranking', [
                        'rows' => $topBooks,
                        'columns' => ['name' => 'Judul', 'loan_count' => 'Dipinjam'],
                    ])
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">Anggota teraktif</div>
                    @include('reports._ranking', [
                        'rows' => $topMembers,
                        'columns' => ['name' => 'Anggota', 'loan_count' => 'Transaksi', 'book_count' => 'Buku'],
                    ])
                </div>
            </div>
        </div>
    @else
        @if (! $hasMember)
            <div class="alert alert-warning">Akun Anda belum memiliki profil anggota. Hubungi petugas perpustakaan.</div>
        @else
            @if ($mine['unpaid_fine_total'] > 0)
                <div class="alert alert-danger">
                    Anda memiliki denda belum lunas sebesar <strong>{{ $rp($mine['unpaid_fine_total']) }}</strong>.
                    Peminjaman baru tidak dapat dilakukan sampai denda dilunasi di petugas.
                </div>
            @endif
            @if ($mine['overdue_loans'] > 0)
                <div class="alert alert-warning">
                    Ada <strong>{{ $mine['overdue_loans'] }}</strong> peminjaman yang melewati jatuh tempo. Segera kembalikan agar denda tidak bertambah.
                </div>
            @endif

            <div class="row g-3 mb-4">
                @php
                    $cards = [
                        ['Buku sedang dipinjam', $mine['active_books']],
                        ['Jatuh tempo terdekat', $mine['next_due'] ?? '-'],
                        ['Denda belum lunas', $rp($mine['unpaid_fine_total'])],
                        ['Reservasi aktif', $mine['open_reservations']],
                    ];
                @endphp
                @foreach ($cards as [$label, $value])
                    <div class="col-6 col-lg-3">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <div class="text-muted small">{{ $label }}</div>
                                <div class="fs-3 fw-semibold">{{ $value }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($recommended->isNotEmpty())
                <h2 class="h5 mb-2">Rekomendasi untuk Anda</h2>
                <div class="row g-3">
                    @foreach ($recommended as $book)
                        @includeIf('catalog._card', ['book' => $book, 'reason' => $book->recommendation_reason ?? null])
                    @endforeach
                </div>
            @elseif (Route::has('catalog.index'))
                <a href="{{ route('catalog.index') }}" class="btn btn-primary">Jelajahi katalog</a>
            @endif
        @endif
    @endif
@endsection

@if ($mode === 'staff')
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
        <script>
            new Chart(document.getElementById('trendChart'), {
                type: 'bar',
                data: {
                    labels: @json($trendLabels),
                    datasets: [{ label: 'Transaksi peminjaman', data: @json($trendValues), backgroundColor: '#0d6efd' }]
                },
                options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
            });
        </script>
    @endpush
@endif
