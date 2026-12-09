<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Aman dijalankan walau migrasi books lama sudah punya kolom ini (dicek dulu).
return new class extends Migration {
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            if (!Schema::hasColumn('books', 'cover_path')) {
                $table->string('cover_path')->nullable();
            }
            if (!Schema::hasColumn('books', 'ebook_path')) {
                $table->string('ebook_path')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Sengaja kosong: kolom mungkin berasal dari migrasi books asli.
    }
};
