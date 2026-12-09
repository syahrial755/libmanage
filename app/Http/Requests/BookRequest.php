<?php

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dibatasi middleware role:admin,petugas di route
    }

    protected function prepareForValidation(): void
    {
        $isbn = strtoupper(preg_replace('/[\s-]+/', '', (string) $this->input('isbn')));
        $this->merge(['isbn' => $isbn === '' ? null : $isbn]);
    }

    public function rules(): array
    {
        $book = $this->route('book');
        $id = $book instanceof Model ? $book->getKey() : $book;

        return [
            'title' => ['required', 'string', 'max:200'],
            'isbn' => ['nullable', 'regex:/^(\d{9}[\dX]|\d{13})$/', Rule::unique('books', 'isbn')->ignore($id)],
            'author_id' => ['required', 'integer', 'exists:authors,id'],
            'publisher_id' => ['required', 'integer', 'exists:publishers,id'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'stock' => ['required', 'integer', 'min:0', 'max:9999'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'ebook' => ['nullable', 'file', 'mimes:pdf,epub', 'max:20480'],
            'remove_cover' => ['nullable', 'boolean'],
            'remove_ebook' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul', 'isbn' => 'ISBN', 'author_id' => 'penulis',
            'publisher_id' => 'penerbit', 'category_id' => 'kategori',
            'description' => 'deskripsi', 'stock' => 'stok',
            'cover' => 'cover', 'ebook' => 'file e-book',
        ];
    }

    public function messages(): array
    {
        return [
            'isbn.regex' => 'ISBN harus 10 atau 13 digit (tanda hubung boleh, ISBN-10 boleh berakhiran X).',
            'isbn.unique' => 'ISBN sudah terdaftar pada buku lain.',
        ];
    }
}
