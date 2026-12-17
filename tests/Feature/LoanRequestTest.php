<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\LoanRequest;
use App\Models\Member;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanRequestTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config(['library.loan_days' => 7, 'library.max_active_books' => 3]);
    }

    private function makeUser(string $role): User
    {
        $n = ++$this->seq;

        return User::create([
            'name' => "Pengguna {$n}",
            'email' => "pengguna{$n}@uji.test",
            'password' => 'password',
            'role' => $role,
        ]);
    }

    private function makeMember(string $status = 'aktif'): Member
    {
        $user = $this->makeUser(User::ROLE_ANGGOTA);

        return Member::create([
            'user_id' => $user->id,
            'member_code' => sprintf('MBR-%04d', $user->id),
            'status' => $status,
        ]);
    }

    private function makeBook(int $stock = 2): Book
    {
        $n = ++$this->seq;

        return Book::create([
            'title' => "Buku {$n}",
            'category_id' => Category::firstOrCreate(['slug' => 'umum'], ['name' => 'Umum'])->id,
            'author_id' => Author::firstOrCreate(['name' => 'Penulis Uji'])->id,
            'publisher_id' => Publisher::firstOrCreate(['name' => 'Penerbit Uji'])->id,
            'stock' => $stock,
            'price' => 50000,
        ]);
    }

    public function test_anggota_bisa_mengajukan_dan_stok_belum_berkurang(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook(2);

        $this->actingAs($member->user)
            ->post(route('loan-requests.store'), ['book_id' => $book->id])
            ->assertRedirect(route('loan-requests.index'));

        $this->assertDatabaseHas('loan_requests', [
            'member_id' => $member->id, 'book_id' => $book->id, 'status' => 'menunggu',
        ]);
        $this->assertSame(2, $book->fresh()->stock);
    }

    public function test_pengajuan_ganda_untuk_buku_sama_ditolak(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook();

        $this->actingAs($member->user)->post(route('loan-requests.store'), ['book_id' => $book->id]);
        $this->actingAs($member->user)->post(route('loan-requests.store'), ['book_id' => $book->id])
            ->assertSessionHas('error');

        $this->assertSame(1, LoanRequest::count());
    }

    public function test_stok_habis_tidak_bisa_diajukan(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook(0);

        $this->actingAs($member->user)->post(route('loan-requests.store'), ['book_id' => $book->id])
            ->assertSessionHas('error');

        $this->assertSame(0, LoanRequest::count());
    }

    public function test_anggota_nonaktif_tidak_bisa_mengajukan(): void
    {
        $member = $this->makeMember('nonaktif');
        $book = $this->makeBook();

        $this->actingAs($member->user)->post(route('loan-requests.store'), ['book_id' => $book->id])
            ->assertSessionHas('error');

        $this->assertSame(0, LoanRequest::count());
    }

    public function test_batas_pengajuan_mengikuti_batas_buku_aktif(): void
    {
        $member = $this->makeMember();

        foreach ([1, 2, 3] as $i) {
            $this->actingAs($member->user)->post(route('loan-requests.store'), ['book_id' => $this->makeBook()->id]);
        }

        $this->actingAs($member->user)->post(route('loan-requests.store'), ['book_id' => $this->makeBook()->id])
            ->assertSessionHas('error');

        $this->assertSame(3, LoanRequest::count());
    }

    public function test_petugas_menyetujui_membuat_peminjaman_dan_mengurangi_stok(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook(2);
        $petugas = $this->makeUser(User::ROLE_PETUGAS);

        $this->actingAs($member->user)->post(route('loan-requests.store'), ['book_id' => $book->id]);
        $req = LoanRequest::firstOrFail();

        $this->actingAs($petugas)->post(route('loan-requests.approve', $req))->assertRedirect();

        $req->refresh();
        $this->assertSame('disetujui', $req->status);
        $this->assertNotNull($req->loan_id);
        $this->assertSame(1, $book->fresh()->stock);
        $this->assertDatabaseHas('loans', ['id' => $req->loan_id, 'member_id' => $member->id, 'officer_id' => $petugas->id]);
    }

    public function test_persetujuan_gagal_bila_stok_habis_dan_pengajuan_tetap_menunggu(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook(1);
        $petugas = $this->makeUser(User::ROLE_PETUGAS);

        $this->actingAs($member->user)->post(route('loan-requests.store'), ['book_id' => $book->id]);
        $book->update(['stock' => 0]);

        $this->actingAs($petugas)->post(route('loan-requests.approve', LoanRequest::firstOrFail()))
            ->assertSessionHas('error');

        $this->assertSame('menunggu', LoanRequest::firstOrFail()->status);
    }

    public function test_petugas_menolak_dengan_alasan(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook();
        $petugas = $this->makeUser(User::ROLE_PETUGAS);

        $this->actingAs($member->user)->post(route('loan-requests.store'), ['book_id' => $book->id]);
        $req = LoanRequest::firstOrFail();

        $this->actingAs($petugas)->post(route('loan-requests.reject', $req), ['note' => 'Buku rusak'])
            ->assertSessionHas('success');

        $this->assertSame('ditolak', $req->fresh()->status);
        $this->assertSame('Buku rusak', $req->fresh()->note);
        $this->assertSame(2, $book->fresh()->stock);
    }

    public function test_anggota_bisa_membatalkan_tapi_tidak_milik_orang_lain(): void
    {
        $member = $this->makeMember();
        $other = $this->makeMember();
        $book = $this->makeBook();

        $this->actingAs($member->user)->post(route('loan-requests.store'), ['book_id' => $book->id]);
        $req = LoanRequest::firstOrFail();

        $this->actingAs($other->user)->delete(route('loan-requests.destroy', $req))->assertForbidden();

        $this->actingAs($member->user)->delete(route('loan-requests.destroy', $req))->assertSessionHas('success');
        $this->assertSame('dibatalkan', $req->fresh()->status);
    }

    public function test_anggota_tidak_boleh_menyetujui(): void
    {
        $member = $this->makeMember();
        $book = $this->makeBook();

        $this->actingAs($member->user)->post(route('loan-requests.store'), ['book_id' => $book->id]);

        $this->actingAs($member->user)->post(route('loan-requests.approve', LoanRequest::firstOrFail()))
            ->assertForbidden();
    }

    public function test_halaman_daftar_dan_tombol_di_detail_buku(): void
    {
        $member = $this->makeMember();
        $petugas = $this->makeUser(User::ROLE_PETUGAS);
        $book = $this->makeBook(2);

        $this->actingAs($member->user)->get(route('catalog.show', $book))->assertSee('Ajukan pinjam');
        $this->actingAs($petugas)->get(route('catalog.show', $book))->assertDontSee('Ajukan pinjam');

        $this->actingAs($member->user)->post(route('loan-requests.store'), ['book_id' => $book->id]);

        $this->actingAs($member->user)->get(route('loan-requests.index'))->assertOk()->assertSee($book->title);
        $this->actingAs($petugas)->get(route('loan-requests.index'))->assertOk()->assertSee('Setujui');
    }

    public function test_pengajuan_menunggu_kedaluwarsa_otomatis(): void
    {
        config(['library.loan_request_expire_days' => 2]);
        $member = $this->makeMember();
        $old = LoanRequest::create(['member_id' => $member->id, 'book_id' => $this->makeBook()->id, 'status' => 'menunggu']);
        $old->forceFill(['created_at' => now()->subDays(3)])->save();
        $fresh = LoanRequest::create(['member_id' => $member->id, 'book_id' => $this->makeBook()->id, 'status' => 'menunggu']);

        $this->artisan('library:expire-loan-requests')->assertSuccessful();

        $this->assertSame('dibatalkan', $old->fresh()->status);
        $this->assertStringContainsString('Kedaluwarsa', $old->fresh()->note);
        $this->assertSame('menunggu', $fresh->fresh()->status);
    }

    public function test_menambah_stok_menaikkan_antrean_reservasi(): void
    {
        $member = $this->makeMember();
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $book = $this->makeBook(0);

        $this->actingAs($member->user)->post(route('reservations.store'), ['book_id' => $book->id]);

        $this->actingAs($admin)->put(route('books.update', $book), [
            'title' => $book->title,
            'category_id' => $book->category_id,
            'author_id' => $book->author_id,
            'publisher_id' => $book->publisher_id,
            'stock' => 1,
            'price' => 50000,
        ])->assertRedirect();

        $this->assertDatabaseHas('reservations', ['book_id' => $book->id, 'status' => 'siap_diambil']);
    }
}
