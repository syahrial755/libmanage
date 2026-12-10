<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Aman dijalankan walau migrasi members lama sudah punya kolom ini (dicek dulu).
return new class extends Migration {
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            if (!Schema::hasColumn('members', 'phone')) {
                $table->string('phone', 20)->nullable();
            }
            if (!Schema::hasColumn('members', 'address')) {
                $table->string('address', 500)->nullable();
            }
        });
    }

    public function down(): void
    {
        // Sengaja kosong: kolom mungkin berasal dari migrasi members asli.
    }
};
