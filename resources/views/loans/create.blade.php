@extends('layouts.app')

@section('title', 'Peminjaman Baru')

@section('content')
    <h1 class="h4 mb-3">Peminjaman baru</h1>

    <p class="text-muted">
        Aturan: maksimal {{ config('library.max_active_books') }} buku aktif per anggota,
        lama pinjam {{ config('library.loan_days') }} hari, dan anggota dengan denda belum lunas tidak dapat meminjam.
    </p>

    <form method="POST" action="{{ route('loans.store') }}" class="card shadow-sm">
        @csrf
        <div class="card-body">
            <div class="mb-3">
                <label for="member_id" class="form-label">Anggota</label>
                <select id="member_id" name="member_id" class="form-select" required>
                    <option value="">-- Pilih anggota --</option>
                    @foreach ($members as $member)
                        <option value="{{ $member->id }}" @selected((string) old('member_id') === (string) $member->id)>
                            {{ $member->member_code }} - {{ $member->user?->name ?? 'Tanpa akun' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Buku (hanya yang stoknya &gt; 0)</label>
                <div class="list-group">
                    @forelse ($books as $book)
                        <label class="list-group-item d-flex align-items-start gap-2">
                            <input type="checkbox" name="book_ids[]" value="{{ $book->id }}" class="form-check-input mt-1"
                                   @checked(in_array($book->id, (array) old('book_ids', [])))>
                            <span>
                                <strong>{{ $book->title }}</strong>
                                <span class="text-muted">- {{ $book->author?->name }}</span>
                                <span class="d-block small text-muted">
                                    Stok {{ $book->stock }}
                                    @if ($book->held > 0)
                                        , ditahan untuk reservasi: {{ $book->held }}
                                    @endif
                                </span>
                            </span>
                        </label>
                    @empty
                        <div class="list-group-item text-muted">Tidak ada buku yang tersedia.</div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="card-footer d-flex gap-2">
            <button type="submit" class="btn btn-primary">Catat peminjaman</button>
            <a href="{{ route('loans.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
@endsection
