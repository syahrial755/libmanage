<?php

namespace Tests\Feature;

use App\Exceptions\LoanRuleViolation;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Publisher;
use App\Models\Reservation;
use App\Models\User;
use App\Services\LoanService;
use App\Services\ReservationQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LoanFlowTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'library.loan_days' => 7,
            'library.max_active_books' => 3,
            'library.fine_per_day' => 1000,
            'library.reservation_hold_days' => 2,
        ]);

        Carbon::setTestNow('2026-12-10 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function makeMember(string $status = 'aktif'): Member
    {
        $n = ++$this->seq;

        $user = User::create([
            'name' => "Anggota {$n}",
            'email' => "anggota{$n}@uji.test",
            'password' => 'password',
            'role' => User::ROLE_ANGGOTA,
        ]);

        return Member::create([
            'user_id' => $user->id,
            'member_code' => sprintf('MBR-%04d', $n),
            'status' => $status,
        ]);
    }

    private function makeBook(int $stock = 1, float $price = 85000): Book
    {
        $n = ++$this->seq;

        return Book::create([
            'title' => "Buku {$n}",
            'category_id' => Category::firstOrCreate(['slug' => 'umum'], ['name' => 'Umum'])->id,
            'author_id' => Author::firstOrCreate(['name' => 'Penulis Uji'])->id,
            'publisher_id' => Publisher::firstOrCreate(['name' => 'Penerbit Uji'])->id,
            'stock' => $stock,
            'price' => $price,
        ]);
    }

    private function service(): LoanService
    {
        return app(LoanService::class);
    }

    private function queue(): ReservationQueue
    {
        return app(ReservationQueue::class);
    }

    // ---- Algoritma 2: validasi peminjaman ----

    public function test_checkout_mencatat_pinjaman_dan_mengurangi_stok(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook(2);

        $loan = $this->service()->checkout($member, [$book->id]);

        $this->assertSame('dipinjam', $loan->status);
        $this->assertSame('2026-12-17', $loan->due_date->toDateString());
        $this->assertCount(1, $loan->details);
        $this->assertSame(1, $book->fresh()->stock);
    }

    public function test_batas_tiga_buku_aktif(): void
    {
        $member = $this->makeMember();
        $books = [$this->makeBook(), $this->makeBook(), $this->makeBook(), $this->makeBook()];

        $this->service()->checkout($member, [$books[0]->id, $books[1]->id, $books[2]->id]);

        $this->expectException(LoanRuleViolation::class);
        $this->service()->checkout($member, [$books[3]->id]);
    }

    public function test_stok_habis_ditolak(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook(0);

        $this->expectException(LoanRuleViolation::class);
        $this->service()->checkout($member, [$book->id]);
    }

    public function test_anggota_nonaktif_ditolak(): void
    {
        $member = $this->makeMember('nonaktif');
        $book = $this->makeBook();

        $this->expectException(LoanRuleViolation::class);
        $this->service()->checkout($member, [$book->id]);
    }

    public function test_denda_belum_lunas_memblokir_peminjaman(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook();

        $oldLoan = Loan::create([
            'member_id' => $member->id,
            'loan_date' => '2026-11-01',
            'due_date' => '2026-11-08',
            'returned_at' => '2026-11-10',
            'status' => 'dikembalikan',
        ]);
        Fine::create(['loan_id' => $oldLoan->id, 'days_late' => 2, 'amount' => 2000, 'status' => 'belum_lunas']);

        $this->expectException(LoanRuleViolation::class);
        $this->service()->checkout($member, [$book->id]);
    }

    public function test_tidak_boleh_meminjam_buku_yang_sama_dua_kali(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook(2);

        $this->service()->checkout($member, [$book->id]);

        $this->expectException(LoanRuleViolation::class);
        $this->service()->checkout($member, [$book->id]);
    }

    // ---- Algoritma 1: denda saat pengembalian ----

    public function test_pengembalian_tepat_waktu_tanpa_denda(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook();
        $loan = $this->service()->checkout($member, [$book->id]);

        Carbon::setTestNow('2026-12-17 15:00:00');
        $loan = $this->service()->returnLoan($loan);

        $this->assertSame('dikembalikan', $loan->status);
        $this->assertNull($loan->fine);
        $this->assertSame(1, $book->fresh()->stock);
    }

    public function test_pengembalian_terlambat_membuat_denda(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook();
        $loan = $this->service()->checkout($member, [$book->id]);

        Carbon::setTestNow('2026-12-20 10:00:00');
        $loan = $this->service()->returnLoan($loan);

        $this->assertNotNull($loan->fine);
        $this->assertSame(3, $loan->fine->days_late);
        $this->assertEquals(3000, (float) $loan->fine->amount);
        $this->assertSame('belum_lunas', $loan->fine->status);
    }

    public function test_denda_dibatasi_total_harga_buku(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook(1, 2500);
        $loan = $this->service()->checkout($member, [$book->id]);

        Carbon::setTestNow('2026-12-27 10:00:00'); // terlambat 10 hari = 10.000, batas 2.500
        $loan = $this->service()->returnLoan($loan);

        $this->assertSame(10, $loan->fine->days_late);
        $this->assertEquals(2500, (float) $loan->fine->amount);
    }

    public function test_pengembalian_ganda_ditolak(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook();
        $loan = $this->service()->checkout($member, [$book->id]);

        $this->service()->returnLoan($loan);

        $this->expectException(LoanRuleViolation::class);
        $this->service()->returnLoan($loan);
    }

    public function test_denda_lunas_membuka_kembali_peminjaman(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook();
        $loan = $this->service()->checkout($member, [$book->id]);

        Carbon::setTestNow('2026-12-20 10:00:00');
        $loan = $this->service()->returnLoan($loan);
        $this->service()->markFinePaid($loan->fine);

        $again = $this->service()->checkout($member, [$book->id]);
        $this->assertSame('dipinjam', $again->status);
    }

    // ---- Algoritma 3: antrean reservasi FIFO ----

    /** @return array{0: Book, 1: Loan, 2: Member, 3: Member, 4: Reservation, 5: Reservation} */
    private function skenarioAntrean(): array
    {
        $book = $this->makeBook(1);
        $peminjam = $this->makeMember();
        $b = $this->makeMember();
        $c = $this->makeMember();

        $loan = $this->service()->checkout($peminjam, [$book->id]); // stok -> 0

        $resB = $this->queue()->reserve($b, $book->fresh());

        Carbon::setTestNow('2026-12-10 09:01:00');
        $resC = $this->queue()->reserve($c, $book->fresh());

        return [$book, $loan, $b, $c, $resB, $resC];
    }

    public function test_reservasi_ditolak_jika_buku_tersedia(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook(2);

        $this->expectException(LoanRuleViolation::class);
        $this->queue()->reserve($member, $book);
    }

    public function test_reservasi_ganda_ditolak(): void
    {
        $book = $this->makeBook(0);
        $member = $this->makeMember();

        $this->queue()->reserve($member, $book);

        $this->expectException(LoanRuleViolation::class);
        $this->queue()->reserve($member, $book);
    }

    public function test_pengembalian_menaikkan_antrean_tertua(): void
    {
        [$book, $loan, , , $resB, $resC] = $this->skenarioAntrean();

        Carbon::setTestNow('2026-12-12 10:00:00');
        $this->service()->returnLoan($loan);

        $resB->refresh();
        $resC->refresh();

        $this->assertSame('siap_diambil', $resB->status);
        $this->assertSame('2026-12-14 10:00:00', $resB->expires_at->format('Y-m-d H:i:s'));
        $this->assertSame('menunggu', $resC->status);
        $this->assertSame(1, $book->fresh()->stock);
    }

    public function test_salinan_yang_ditahan_tidak_bisa_dipinjam_anggota_lain(): void
    {
        [$book, $loan] = $this->skenarioAntrean();
        $orangLain = $this->makeMember();

        Carbon::setTestNow('2026-12-12 10:00:00');
        $this->service()->returnLoan($loan);

        $this->expectException(LoanRuleViolation::class);
        $this->service()->checkout($orangLain, [$book->id]);
    }

    public function test_pemilik_reservasi_bisa_meminjam_dan_reservasi_menjadi_diambil(): void
    {
        [$book, $loan, $b, , $resB] = $this->skenarioAntrean();

        Carbon::setTestNow('2026-12-12 10:00:00');
        $this->service()->returnLoan($loan);

        $newLoan = $this->service()->checkout($b, [$book->id]);

        $this->assertSame('dipinjam', $newLoan->status);
        $this->assertSame('diambil', $resB->fresh()->status);
        $this->assertSame(0, $book->fresh()->stock);
    }

    public function test_kedaluwarsa_menaikkan_antrean_berikutnya(): void
    {
        [, $loan, , , $resB, $resC] = $this->skenarioAntrean();

        Carbon::setTestNow('2026-12-12 10:00:00');
        $this->service()->returnLoan($loan);

        Carbon::setTestNow('2026-12-15 10:00:00'); // lewat batas 14 Des 10:00
        $expired = $this->queue()->expireOverdue();

        $this->assertSame(1, $expired);
        $this->assertSame('kedaluwarsa', $resB->fresh()->status);
        $this->assertSame('siap_diambil', $resC->fresh()->status);
    }

    public function test_pembatalan_penahanan_menaikkan_antrean_berikutnya(): void
    {
        [, $loan, , , $resB, $resC] = $this->skenarioAntrean();

        Carbon::setTestNow('2026-12-12 10:00:00');
        $this->service()->returnLoan($loan);

        $this->queue()->cancel($resB->fresh());

        $this->assertSame('dibatalkan', $resB->fresh()->status);
        $this->assertSame('siap_diambil', $resC->fresh()->status);
    }

    // ---- Akses HTTP ----

    public function test_anggota_tidak_boleh_membuka_halaman_peminjaman_staf(): void
    {
        $anggota = $this->makeMember()->user;

        $this->actingAs($anggota)->get(route('loans.index'))->assertForbidden();
        $this->actingAs($anggota)->get(route('my-loans.index'))->assertOk();
    }

    public function test_petugas_bisa_mencatat_peminjaman_lewat_form(): void
    {
        $petugas = User::create([
            'name' => 'Petugas Uji',
            'email' => 'petugas@uji.test',
            'password' => 'password',
            'role' => User::ROLE_PETUGAS,
        ]);
        $member = $this->makeMember();
        $book = $this->makeBook(2);

        $this->actingAs($petugas)->get(route('loans.index'))->assertOk();
        $this->actingAs($petugas)->get(route('loans.create'))->assertOk();

        $response = $this->actingAs($petugas)->post(route('loans.store'), [
            'member_id' => $member->id,
            'book_ids' => [$book->id],
        ]);

        $loan = Loan::firstOrFail();
        $response->assertRedirect(route('loans.show', $loan));
        $this->actingAs($petugas)->get(route('loans.show', $loan))->assertOk()->assertSee($book->title);
        $this->assertSame($petugas->id, $loan->officer_id);
    }

    public function test_anggota_hanya_bisa_membatalkan_reservasi_miliknya(): void
    {
        $book = $this->makeBook(0);
        $pemilik = $this->makeMember();
        $orangLain = $this->makeMember();

        $reservation = $this->queue()->reserve($pemilik, $book);

        $this->actingAs($orangLain->user)
            ->delete(route('reservations.destroy', $reservation))
            ->assertForbidden();

        $this->actingAs($pemilik->user)
            ->delete(route('reservations.destroy', $reservation))
            ->assertRedirect();

        $this->assertSame('dibatalkan', $reservation->fresh()->status);
    }
}
