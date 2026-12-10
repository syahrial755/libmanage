<div class="col-6 col-md-4 col-lg-2">
    <div class="card h-100">
        @if ($book->cover_path)
            <img src="{{ Storage::disk('public')->url($book->cover_path) }}" class="card-img-top" alt="Cover {{ $book->title }}" style="aspect-ratio: 2/3; object-fit: cover">
        @else
            <div class="bg-light text-muted d-flex align-items-center justify-content-center" style="aspect-ratio: 2/3">Tanpa cover</div>
        @endif
        <div class="card-body p-2">
            <a href="{{ route('catalog.show', $book) }}" class="stretched-link text-decoration-none fw-semibold small">{{ $book->title }}</a>
            <div class="small text-muted">{{ $book->author?->name }}</div>
            <span class="badge {{ $book->stock > 0 ? 'text-bg-success' : 'text-bg-secondary' }} mt-1">{{ $book->stock > 0 ? 'Tersedia' : 'Habis' }}</span>
            @isset($reason)
                <div class="small text-muted mt-1">{{ $reason }}</div>
            @endisset
        </div>
    </div>
</div>
