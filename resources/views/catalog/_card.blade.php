@once
    @push('styles')
        @include('catalog._styles')
    @endpush
@endonce
<div class="col-6 col-md-4 col-lg-2">
    <a href="{{ route('catalog.show', $book) }}" class="book-card h-100 text-decoration-none">
        <div class="book-cover">
            @if ($book->cover_path)
                <img src="{{ Storage::disk('public')->url($book->cover_path) }}" alt="Cover {{ $book->title }}" loading="lazy">
            @else
                <div class="book-cover-empty">Tanpa cover</div>
            @endif
            <span class="book-badge {{ $book->stock > 0 ? 'is-ok' : 'is-out' }}">{{ $book->stock > 0 ? 'Tersedia' : 'Habis' }}</span>
        </div>
        <div class="book-info">
            @if ($book->category)
                <div class="book-cat">{{ $book->category->name }}</div>
            @endif
            <div class="book-title">{{ $book->title }}</div>
            <div class="book-author">{{ $book->author?->name }}</div>
            @isset($reason)
                <div class="book-reason">{{ $reason }}</div>
            @endisset
        </div>
    </a>
</div>
