<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    /**
     * Data katalog contoh berisi judul buku ASLI (penulis, penerbit, dan tahun terbit
     * sesuai edisi pertama/edisi yang dirujuk). Deskripsi ditulis sendiri (ringkas, bukan
     * salinan blurb penerbit). Stok dan harga hanya contoh untuk demo.
     * ISBN hanya diisi bila yakin; sisanya dilengkapi otomatis oleh
     * `php artisan books:fetch-covers`. Aman dijalankan ulang (updateOrCreate).
     */
    public function run(): void
    {
        $categories = [
            'Teknologi', 'Sains', 'Fiksi', 'Sejarah', 'Bisnis',
            'Fantasi', 'Anak-anak', 'Pengembangan Diri',
        ];
        foreach ($categories as $name) {
            Category::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        $this->removeOldDemoData();

        $gpu = 'Gramedia Pustaka Utama';
        $rep = 'Republika Penerbit';

        // [isbn|null, judul, kategori, penulis, penerbit, tahun, stok, harga, deskripsi]
        $books = [
            // --- Teknologi ---
            ['9780132350884', 'Clean Code: A Handbook of Agile Software Craftsmanship', 'Teknologi', 'Robert C. Martin', 'Prentice Hall', 2008, 4, 450000,
                'Panduan menulis kode yang bersih dan mudah dirawat: penamaan, fungsi, komentar, pengujian, dan refactoring, dilengkapi studi kasus.'],
            ['9780135957059', 'The Pragmatic Programmer (20th Anniversary Edition)', 'Teknologi', 'David Thomas & Andrew Hunt', 'Addison-Wesley', 2019, 3, 520000,
                'Kumpulan kebiasaan dan praktik pragmatis bagi pemrogram, dari mengelola kompleksitas sampai bekerja dalam tim, diperbarui untuk praktik modern.'],
            ['9780262033848', 'Introduction to Algorithms (Third Edition)', 'Teknologi', 'Thomas H. Cormen', 'MIT Press', 2009, 3, 980000,
                'Buku teks rujukan algoritma: analisis kompleksitas, pengurutan, struktur data, graf, dan pemrograman dinamis.'],
            ['9781449373320', 'Designing Data-Intensive Applications', 'Teknologi', 'Martin Kleppmann', "O'Reilly Media", 2017, 3, 650000,
                'Membahas prinsip di balik basis data, replikasi, partisi, transaksi, dan sistem terdistribusi untuk aplikasi yang andal dan skalabel.'],
            ['9781593279509', 'Eloquent JavaScript (Third Edition)', 'Teknologi', 'Marijn Haverbeke', 'No Starch Press', 2018, 5, 480000,
                'Pengantar JavaScript modern lewat bahasa, DOM, dan pemrograman di peramban maupun Node.js, dengan banyak latihan.'],

            // --- Sains ---
            ['9780553380163', 'A Brief History of Time', 'Sains', 'Stephen Hawking', 'Bantam Books', 1988, 4, 220000,
                'Penjelasan populer tentang Big Bang, lubang hitam, kerucut cahaya, dan upaya fisika menyatukan teori alam semesta.'],
            [null, 'Cosmos', 'Sains', 'Carl Sagan', 'Random House', 1980, 3, 210000,
                'Perjalanan lintas ruang dan waktu yang menelusuri asal-usul alam semesta, kehidupan, dan cara manusia memahaminya lewat sains.'],
            [null, 'The Selfish Gene', 'Sains', 'Richard Dawkins', 'Oxford University Press', 1976, 3, 240000,
                'Memperkenalkan sudut pandang evolusi yang berpusat pada gen, serta gagasan tentang meme sebagai replikator budaya.'],
            [null, 'Astrophysics for People in a Hurry', 'Sains', 'Neil deGrasse Tyson', 'W. W. Norton & Company', 2017, 5, 200000,
                'Ringkasan padat tentang alam semesta, materi gelap, dan hukum fisika yang ditulis untuk pembaca awam.'],

            // --- Fiksi ---
            [null, 'Laskar Pelangi', 'Fiksi', 'Andrea Hirata', 'Bentang Pustaka', 2005, 6, 98000,
                'Kisah sepuluh anak di sekolah sederhana di Belitung yang berjuang menimba ilmu dengan bimbingan guru-guru yang penuh dedikasi.'],
            [null, 'Bumi Manusia', 'Fiksi', 'Pramoedya Ananta Toer', 'Hasta Mitra', 1980, 4, 120000,
                'Buku pertama Tetralogi Buru; kisah Minke, pribumi terpelajar di masa kolonial Hindia Belanda, bersama Nyai Ontosoroh.'],
            [null, 'Negeri 5 Menara', 'Fiksi', 'Ahmad Fuadi', 'Gramedia Pustaka Utama', 2009, 5, 95000,
                'Enam santri dari berbagai daerah belajar di pesantren di Jawa Timur dengan mantra "man jadda wajada".'],
            [null, 'Pulang', 'Fiksi', 'Leila S. Chudori', 'Kepustakaan Populer Gramedia', 2012, 3, 110000,
                'Novel tentang eksil politik Indonesia di Paris pascatragedi 1965 dan anak-anak mereka yang mencari makna pulang.'],
            [null, 'Dilan: Dia adalah Dilanku Tahun 1990', 'Fiksi', 'Pidi Baiq', 'Pastel Books', 2014, 6, 89000,
                'Kisah cinta Milea dan Dilan di Bandung tahun 1990, dituturkan dari kenangan Milea.'],

            // --- Fantasi ---
            [null, "Harry Potter and the Philosopher's Stone", 'Fantasi', 'J. K. Rowling', 'Bloomsbury', 1997, 5, 180000,
                'Harry Potter mengetahui dirinya penyihir dan memulai tahun pertama di Sekolah Sihir Hogwarts.'],
            [null, 'The Hobbit', 'Fantasi', 'J. R. R. Tolkien', 'George Allen & Unwin', 1937, 4, 170000,
                'Bilbo Baggins diajak penyihir Gandalf dan para kurcaci dalam petualangan merebut kembali harta dari naga Smaug.'],
            [null, 'The Lion, the Witch and the Wardrobe', 'Fantasi', 'C. S. Lewis', 'Geoffrey Bles', 1950, 3, 150000,
                'Empat bersaudara menemukan dunia Narnia lewat sebuah lemari dan terlibat perang melawan Penyihir Putih.'],

            // --- Sejarah ---
            ['9780062316097', 'Sapiens: A Brief History of Humankind', 'Sejarah', 'Yuval Noah Harari', 'Harper', 2015, 5, 230000,
                'Menelusuri sejarah manusia dari Revolusi Kognitif, pertanian, hingga ilmu pengetahuan modern.'],
            [null, 'Guns, Germs, and Steel', 'Sejarah', 'Jared Diamond', 'W. W. Norton & Company', 1997, 3, 220000,
                'Menjelaskan faktor geografi dan lingkungan yang membentuk perbedaan perkembangan masyarakat di berbagai benua.'],
            [null, 'Sejarah Indonesia Modern 1200-2008', 'Sejarah', 'M. C. Ricklefs', 'Serambi Ilmu Semesta', 2008, 4, 175000,
                'Tinjauan sejarah Indonesia sejak masuknya Islam hingga era reformasi.'],
            [null, 'Nusantara: Sejarah Indonesia', 'Sejarah', 'Bernard H. M. Vlekke', 'Kepustakaan Populer Gramedia', 2008, 2, 160000,
                'Sejarah kepulauan Nusantara dari masa awal hingga masa kolonial, ditulis oleh sejarawan Belanda.'],

            // --- Bisnis ---
            [null, 'Rich Dad Poor Dad', 'Bisnis', 'Robert T. Kiyosaki', 'Plata Publishing', 1997, 5, 130000,
                'Membandingkan pola pikir dua "ayah" tentang uang, aset, dan kebebasan finansial.'],
            ['9780307887894', 'The Lean Startup', 'Bisnis', 'Eric Ries', 'Crown Business', 2011, 4, 250000,
                'Pendekatan membangun usaha rintisan lewat eksperimen cepat, produk layak minimum, dan pembelajaran tervalidasi.'],
            ['9780804139298', 'Zero to One', 'Bisnis', 'Peter Thiel', 'Crown Business', 2014, 3, 240000,
                'Pandangan tentang cara membangun usaha yang menciptakan sesuatu yang benar-benar baru, bukan sekadar meniru.'],
            [null, 'Good to Great', 'Bisnis', 'Jim Collins', 'HarperBusiness', 2001, 0, 260000,
                'Riset tentang perusahaan yang melesat dari biasa-biasa saja menjadi unggul dan faktor yang membedakannya.'],
            ['9780857197689', 'The Psychology of Money', 'Bisnis', 'Morgan Housel', 'Harriman House', 2020, 5, 230000,
                'Kumpulan cerita pendek tentang perilaku manusia terhadap uang, investasi, dan risiko.'],

            // --- Anak-anak ---
            [null, 'The Little Prince', 'Anak-anak', 'Antoine de Saint-Exupery', 'Reynal & Hitchcock', 1943, 5, 110000,
                'Pilot yang terdampar di gurun bertemu pangeran kecil dari asteroid yang bercerita tentang persahabatan dan cinta.'],
            [null, "Alice's Adventures in Wonderland", 'Anak-anak', 'Lewis Carroll', 'Macmillan', 1865, 4, 90000,
                'Alice mengejar kelinci putih ke dalam lubang dan tiba di dunia aneh penuh tokoh unik.'],
            [null, "Charlotte's Web", 'Anak-anak', 'E. B. White', 'Harper & Brothers', 1952, 4, 95000,
                'Persahabatan babi bernama Wilbur dan laba-laba Charlotte yang menyelamatkannya dengan kata-kata di jaring.'],
            [null, 'Matilda', 'Anak-anak', 'Roald Dahl', 'Jonathan Cape', 1988, 5, 100000,
                'Matilda, gadis cilik jenius dengan kemampuan istimewa, menghadapi keluarga dan kepala sekolah yang kejam.'],

            // --- Pengembangan Diri ---
            ['9780735211292', 'Atomic Habits', 'Pengembangan Diri', 'James Clear', 'Avery', 2018, 6, 220000,
                'Cara praktis membangun kebiasaan baik dan meninggalkan kebiasaan buruk lewat perubahan kecil yang konsisten.'],
            [null, 'The 7 Habits of Highly Effective People', 'Pengembangan Diri', 'Stephen R. Covey', 'Free Press', 1989, 4, 210000,
                'Tujuh kebiasaan untuk efektivitas pribadi dan hubungan antarmanusia, berlandaskan prinsip dan karakter.'],
            [null, 'Filosofi Teras', 'Pengembangan Diri', 'Henry Manampiring', 'Penerbit Buku Kompas', 2018, 6, 98000,
                'Pengantar filsafat Stoa untuk menghadapi emosi negatif dan hidup lebih tenang di zaman modern.'],
            ['9781455586691', 'Deep Work', 'Pengembangan Diri', 'Cal Newport', 'Grand Central Publishing', 2016, 4, 210000,
                'Argumen dan strategi untuk bekerja fokus tanpa gangguan agar menghasilkan karya bernilai tinggi.'],
            [null, 'How to Win Friends and Influence People', 'Pengembangan Diri', 'Dale Carnegie', 'Simon & Schuster', 1936, 5, 150000,
                'Prinsip klasik membangun hubungan, memengaruhi orang lain, dan berkomunikasi dengan empati.'],

            // --- Karya Tere Liye ---
            [null, 'Hafalan Shalat Delisa', 'Fiksi', 'Tere Liye', $rep, 2005, 4, 69000,
                'Novel pertama Tere Liye (2005) yang kemudian diadaptasi menjadi film layar lebar.'],
            [null, 'Rembulan Tenggelam di Wajahmu', 'Fiksi', 'Tere Liye', 'Sabak Grip', 2009, 3, 79000,
                'Novel karya Tere Liye yang terbit pada 2009 dan diadaptasi ke layar lebar pada 2019.'],
            [null, 'Tentang Kamu', 'Fiksi', 'Tere Liye', $rep, 2016, 5, 89000,
                'Novel karya Tere Liye yang terbit pada Oktober 2016 oleh Republika Penerbit.'],
            [null, 'Hujan', 'Fiksi', 'Tere Liye', $gpu, 2016, 4, 84000,
                'Novel karya Tere Liye yang berlatar masa depan Bumi sekitar tahun 2045 sampai 2050.'],
            [null, 'Bumi', 'Fantasi', 'Tere Liye', $gpu, 2014, 6, 92000,
                'Buku pertama serial Bumi, petualangan fantasi yang bermula dari Raib, gadis berusia 15 tahun.'],
            [null, 'Matahari', 'Fantasi', 'Tere Liye', $gpu, 2016, 4, 95000,
                'Buku ketiga serial Bumi yang berfokus pada sosok Ali, pelajar kelas X.'],
            [null, 'Bintang', 'Fantasi', 'Tere Liye', $gpu, 2017, 3, 95000,
                'Buku keempat serial Bumi karya Tere Liye.'],
            [null, 'Ceros dan Batozar', 'Fantasi', 'Tere Liye', $gpu, 2018, 2, 98000,
                'Buku 4,5 serial Bumi, kisah sampingan sebelum masuk ke konflik utama.'],
            [null, 'Komet', 'Fantasi', 'Tere Liye', $gpu, 2018, 3, 98000,
                'Buku kelima serial Bumi yang melanjutkan petualangan Ali, Raib, dan Seli.'],
            [null, 'Nebula', 'Fantasi', 'Tere Liye', $gpu, 2020, 2, 99000,
                'Kelanjutan dari Selena dalam serial Bumi, terbit pada 2020.'],
            [null, 'Si Putih', 'Fantasi', 'Tere Liye', $gpu, 2021, 3, 99000,
                'Novel karya Tere Liye yang berkaitan dengan Klan Aldebaran, terbit pada 2021.'],
            [null, 'Bibi Gill', 'Fantasi', 'Tere Liye', $gpu, 2022, 0, 105000,
                'Novel ke-12 dalam serial Bumi, terbit pada Februari 2022.'],

        ];

        foreach ($books as [$isbn, $title, $category, $author, $publisher, $year, $stock, $price, $description]) {
            $authorModel = Author::firstOrCreate(['name' => $author]);
            $publisherModel = Publisher::firstOrCreate(['name' => $publisher]);

            // Buku dikenali dari ISBN bila ada, kalau tidak dari judul + penulis.
            $match = $isbn !== null
                ? ['isbn' => $isbn]
                : ['title' => $title, 'author_id' => $authorModel->id];

            $attributes = [
                'title' => $title,
                'category_id' => Category::where('name', $category)->value('id'),
                'author_id' => $authorModel->id,
                'publisher_id' => $publisherModel->id,
                'year' => $year,
                'description' => $description ?? $title,
                'stock' => $stock,
                'price' => $price,
            ];

            // ISBN kosong di seeder tidak boleh menimpa ISBN yang sudah dilengkapi
            // otomatis oleh `books:fetch-covers`.
            if ($isbn !== null) {
                $attributes['isbn'] = $isbn;
            }

            Book::updateOrCreate($match, $attributes);
        }
    }

    /**
     * Hapus data contoh lama (buku fiktif, ISBN 97860200000xx) yang belum dipakai transaksi,
     * beserta penulis/penerbit fiktifnya bila sudah tidak punya buku. Data yang sudah
     * dipakai pinjaman/reservasi/pengajuan dibiarkan agar riwayat tidak rusak.
     */
    private function removeOldDemoData(): void
    {
        $usedIds = DB::table('loan_details')->pluck('book_id')
            ->merge(DB::table('reservations')->pluck('book_id'))
            ->merge(Schema::hasTable('loan_requests') ? DB::table('loan_requests')->pluck('book_id') : collect())
            ->unique()
            ->all();

        $old = Book::where('isbn', 'like', '97860200000%')->whereNotIn('id', $usedIds)->get();
        foreach ($old as $book) {
            if ($book->cover_path && str_starts_with($book->cover_path, 'covers/seed-')) {
                Storage::disk('public')->delete($book->cover_path);
            }
            $book->delete();
        }

        Author::whereIn('name', ['Rina Wijaya', 'Dewi Lestari Putri', 'Hendra Kusuma', 'Maya Anggraini', 'Fajar Nugroho'])
            ->whereNotIn('id', Book::select('author_id'))
            ->delete();

        Publisher::whereIn('name', ['Penerbit Nusantara Ilmu', 'Cakrawala Pustaka', 'Media Aksara'])
            ->whereNotIn('id', Book::select('publisher_id'))
            ->delete();
    }
}
