<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug'];

    // Slug dibuat otomatis dari nama bila kosong (kolom slug wajib dan unik).
    protected static function booted(): void
    {
        static::saving(function (Category $category) {
            if (filled($category->slug)) {
                return;
            }

            $base = Str::slug((string) $category->name) ?: 'kategori';
            $slug = $base;
            $i = 2;
            while (static::where('slug', $slug)->where('id', '!=', $category->id ?? 0)->exists()) {
                $slug = $base . '-' . $i++;
            }
            $category->slug = $slug;
        });
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }
}
