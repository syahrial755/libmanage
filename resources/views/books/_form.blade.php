@php($isEdit = $book->exists)
<form method="POST" enctype="multipart/form-data"
      action="{{ $isEdit ? route('books.update', $book) : route('books.store') }}" style="max-width: 720px">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="mb-3">
        <label for="title" class="form-label">Judul</label>
        <input type="text" id="title" name="title" value="{{ old('title', $book->title) }}"
               class="form-control @error('title') is-invalid @enderror" required maxlength="200">
        @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="isbn" class="form-label">ISBN</label>
            <input type="text" id="isbn" name="isbn" value="{{ old('isbn', $book->isbn) }}"
                   class="form-control @error('isbn') is-invalid @enderror" placeholder="978-602-xxxx-xx-x">
            @error('isbn') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label for="stock" class="form-label">Stok</label>
            <input type="number" id="stock" name="stock" min="0" max="9999" value="{{ old('stock', $book->stock ?? 1) }}"
                   class="form-control @error('stock') is-invalid @enderror" required>
            @error('stock') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="row g-3 mb-3">
        @foreach ([
            'author_id' => ['Penulis', $authors],
            'publisher_id' => ['Penerbit', $publishers],
            'category_id' => ['Kategori', $categories],
        ] as $field => [$label, $options])
            <div class="col-md-4">
                <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                <select id="{{ $field }}" name="{{ $field }}" class="form-select @error($field) is-invalid @enderror" required>
                    <option value="">Pilih...</option>
                    @foreach ($options as $option)
                        <option value="{{ $option->id }}" @selected(old($field, $book->{$field}) == $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
                @error($field) <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        @endforeach
    </div>

    <div class="mb-3">
        <label for="description" class="form-label">Deskripsi</label>
        <textarea id="description" name="description" rows="4"
                  class="form-control @error('description') is-invalid @enderror">{{ old('description', $book->description) }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="cover" class="form-label">Cover (jpg/png/webp, maks 2 MB)</label>
            <input type="file" id="cover" name="cover" accept="image/*" class="form-control @error('cover') is-invalid @enderror">
            @error('cover') <div class="invalid-feedback">{{ $message }}</div> @enderror
            @if ($isEdit && $book->cover_path)
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="remove_cover" value="1" id="remove_cover">
                    <label class="form-check-label" for="remove_cover">Hapus cover saat ini</label>
                </div>
            @endif
        </div>
        <div class="col-md-6">
            <label for="ebook" class="form-label">E-book (pdf/epub, maks 20 MB)</label>
            <input type="file" id="ebook" name="ebook" class="form-control @error('ebook') is-invalid @enderror">
            @error('ebook') <div class="invalid-feedback">{{ $message }}</div> @enderror
            @if ($isEdit && $book->ebook_path)
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="remove_ebook" value="1" id="remove_ebook">
                    <label class="form-check-label" for="remove_ebook">Hapus e-book saat ini</label>
                </div>
            @endif
        </div>
    </div>

    <button class="btn btn-primary">Simpan</button>
    <a href="{{ route('books.index') }}" class="btn btn-link">Batal</a>
</form>
