@php
    /*
     * Daftar menu navbar. Tiap anggota cukup menambah baris di sini (lewat PR kecil)
     * dan membuat route dengan NAMA yang sama. Menu otomatis disembunyikan
     * selama route-nya belum ada, jadi tidak akan error di tahap pengembangan.
     *
     * Format: [label, nama route, role yang boleh melihat]
     */
    $all = ['admin', 'petugas', 'anggota'];
    $staff = ['admin', 'petugas'];

    $menus = [
        ['Dashboard', 'dashboard', $all],
        ['Katalog', 'catalog.index', $all],
        ['Kelola Buku', 'books.index', $staff],
        ['Kategori', 'categories.index', $staff],
        ['Penulis', 'authors.index', $staff],
        ['Penerbit', 'publishers.index', $staff],
        ['Anggota', 'members.index', $staff],
        ['Peminjaman', 'loans.index', $staff],
        ['Pinjaman Saya', 'my-loans.index', ['anggota']],
        ['Pengajuan', 'loan-requests.index', $all],
        ['Reservasi', 'reservations.index', $all],
        ['Laporan', 'reports.index', $staff],
        ['Profil', 'profile.show', $all],
    ];

    $role = auth()->user()?->role;
@endphp

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}">LibManage</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                @foreach ($menus as [$label, $routeName, $roles])
                    @if (in_array($role, $roles, true) && Route::has($routeName))
                        @php $prefix = \Illuminate\Support\Str::before($routeName, '.'); @endphp
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs($prefix . '.*') || request()->routeIs($routeName) ? 'active' : '' }}"
                               href="{{ route($routeName) }}">{{ $label }}</a>
                        </li>
                    @endif
                @endforeach
            </ul>

            @auth
                <div class="d-flex align-items-center text-white gap-3">
                    <span class="small">
                        {{ auth()->user()->name }}
                        <span class="badge text-bg-secondary">{{ ucfirst(auth()->user()->role) }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-light btn-sm">Keluar</button>
                    </form>
                </div>
            @endauth
        </div>
    </div>
</nav>
