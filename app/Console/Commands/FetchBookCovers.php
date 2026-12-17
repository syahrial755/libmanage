<?php

namespace App\Console\Commands;

use App\Models\Book;
use App\Services\Cover\CoverFetcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class FetchBookCovers extends Command
{
    protected $signature = 'books:fetch-covers
        {--force : Ganti juga cover unduhan sebelumnya (covers/web-*)}
        {--only= : Hanya proses buku yang judulnya mengandung teks ini}
        {--sleep=400 : Jeda antarbuku (milidetik) agar tidak terkena batas API}
        {--insecure : Matikan verifikasi SSL (untuk XAMPP/Windows yang error cURL 60)}';

    protected $description = 'Unduh cover asli buku dari internet (Open Library / Google Books) dan lengkapi ISBN yang kosong';

    public function handle(): int
    {
        $fetcher = new CoverFetcher(!$this->option('insecure'));
        $disk = Storage::disk('public');

        $books = Book::with('author')->orderBy('id')
            ->when($this->option('only'), fn ($q, $t) => $q->where('title', 'like', '%' . $t . '%'))
            ->get();

        $rows = [];
        $ok = $skip = $fail = 0;

        foreach ($books as $book) {
            $path = (string) $book->cover_path;
            $isSvg = str_starts_with($path, 'covers/seed-');
            $isWeb = str_starts_with($path, 'covers/web-');
            $isManual = $path !== '' && !$isSvg && !$isWeb && $disk->exists($path);

            // Cover unggahan manual tidak pernah ditimpa.
            if ($isManual || ($isWeb && !$this->option('force') && $disk->exists($path))) {
                $rows[] = [$book->id, $book->title, $isManual ? 'dilewati (cover manual)' : 'dilewati (sudah ada)'];
                $skip++;
                continue;
            }

            $result = $fetcher->fetch($book->title, (string) $book->author?->name, $book->isbn);

            if (!$result) {
                $rows[] = [$book->id, $book->title, 'GAGAL (cover contoh tetap dipakai)'];
                $fail++;
                usleep((int) $this->option('sleep') * 1000);
                continue;
            }

            $new = 'covers/web-' . $book->id . '.' . $result['ext'];
            $disk->put($new, $result['bytes']);

            if ($path !== '' && $path !== $new && ($isSvg || $isWeb)) {
                $disk->delete($path);
            }

            $data = ['cover_path' => $new];

            // Lengkapi ISBN yang kosong bila unik.
            if (!$book->isbn && !empty($result['isbn']) && !Book::where('isbn', $result['isbn'])->exists()) {
                $data['isbn'] = $result['isbn'];
            }

            $book->forceFill($data)->save();
            $rows[] = [$book->id, $book->title, 'OK - ' . $result['source'] . (isset($data['isbn']) ? ' + ISBN' : '')];
            $ok++;

            usleep((int) $this->option('sleep') * 1000);
        }

        $this->table(['ID', 'Judul', 'Hasil'], $rows);
        $this->info("Selesai: {$ok} berhasil, {$skip} dilewati, {$fail} gagal.");

        if ($fail > 0) {
            $this->warn('Yang gagal bisa diulang (perintah ini aman dijalankan ulang) atau diunggah manual lewat Kelola Buku.');
        }

        return self::SUCCESS;
    }
}
