<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanDetail;
use App\Models\Member;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-09 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function makeUser(string $role, ?string $name = null): User
    {
        $n = ++$this->seq;

        return User::create([
            'name' => $name ?? "Pengguna {$n}",
            'email' => "pengguna{$n}@uji.test",
            'password' => 'password',
            'role' => $role,
        ]);
    }

    private function makeMember(?string $name = null): Member
    {
        $user = $this->makeUser(User::ROLE_ANGGOTA, $name);

        return Member::create([
            'user_id' => $user->id,
            'member_code' => sprintf('MBR-%04d', $user->id),
            'status' => 'aktif',
        ]);
    }

    private function makeBook(string $title, int $stock = 3): Book
    {
        return Book::create([
            'title' => $title,
            'category_id' => Category::firstOrCreate(['slug' => 'umum'], ['name' => 'Umum'])->id,
            'author_id' => Author::firstOrCreate(['name' => 'Penulis Uji'])->id,
            'publisher_id' => Publisher::firstOrCreate(['name' => 'Penerbit Uji'])->id,
            'stock' => $stock,
            'price' => 50000,
        ]);
    }

    /** @param  list<Book>  $books */
    private function makeLoan(Member $member, string $loanDate, string $due, ?string $returned, array $books): Loan
    {
        $loan = Loan::create([
            'member_id' => $member->id,
            'loan_date' => $loanDate,
            'due_date' => $due,
            'returned_at' => $returned,
            'status' => $returned ? 'dikembalikan' : 'dipinjam',
        ]);

        foreach ($books as $book) {
            LoanDetail::create(['loan_id' => $loan->id, 'book_id' => $book->id, 'returned_at' => $returned]);
        }

        return $loan;
    }

    private function makeFine(Loan $loan, int $days, string $status = 'belum_lunas'): Fine
    {
        return Fine::create([
            'loan_id' => $loan->id,
            'days_late' => $days,
            'amount' => $days * 1000,
            'status' => $status,
            'paid_at' => $status === 'lunas' ? now() : null,
        ]);
    }

    /** Data umum: 3 buku populer berbeda, 2 anggota. */
    private function seedActivity(): array
    {
        $bumi = $this->makeBook('Bumi Manusia');
        $cosmos = $this->makeBook('Cosmos');
        $atlas = $this->makeBook('Atlas');
        $budi = $this->makeMember('Budi Santoso');
        $ani = $this->makeMember('Ani Wijaya');

        // Desember: Bumi 3x, Atlas 2x, Cosmos 1x. Budi 2 transaksi, Ani 1.
        $this->makeLoan($budi, '2026-12-02', '2026-12-09', '2026-12-08', [$bumi, $cosmos]);
        $this->makeLoan($budi, '2026-12-05', '2026-12-12', null, [$bumi, $atlas]);
        $this->makeLoan($ani, '2026-12-03', '2026-12-10', null, [$bumi, $atlas]);

        return compact('bumi', 'cosmos', 'atlas', 'budi', 'ani');
    }

    // ---- Akses ----

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
    }

    public function test_anggota_tidak_boleh_membuka_laporan_atau_ekspor(): void
    {
        $this->actingAs($this->makeUser(User::ROLE_ANGGOTA));

        $this->get(route('reports.index'))->assertForbidden();
        $this->get(route('reports.export', ['type' => 'buku']))->assertForbidden();
    }

    public function test_petugas_dan_admin_bisa_membuka_laporan(): void
    {
        foreach ([User::ROLE_PETUGAS, User::ROLE_ADMIN] as $role) {
            $this->actingAs($this->makeUser($role))
                ->get(route('reports.index'))
                ->assertOk()
                ->assertSee('Buku terpopuler');
        }
    }

    // ---- Laporan ----

    public function test_laporan_menampilkan_peringkat_buku_dan_anggota_berurutan(): void
    {
        $this->seedActivity();

        $this->actingAs($this->makeUser(User::ROLE_PETUGAS))
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSeeInOrder(['Bumi Manusia', 'Atlas', 'Cosmos'])
            ->assertSeeInOrder(['Budi Santoso', 'Ani Wijaya']);
    }

    public function test_filter_kustom_hanya_memuat_peminjaman_dalam_rentang(): void
    {
        $data = $this->seedActivity();
        $this->makeLoan($data['ani'], '2026-10-10', '2026-10-17', '2026-10-15', [$this->makeBook('Edensor')]);

        $staff = $this->makeUser(User::ROLE_PETUGAS);

        $this->actingAs($staff)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertDontSee('Edensor');

        $this->actingAs($staff)
            ->get(route('reports.index', ['periode' => 'custom', 'dari' => '2026-10-01', 'sampai' => '2026-10-31']))
            ->assertOk()
            ->assertSee('Edensor')
            ->assertDontSee('Bumi Manusia');
    }

    public function test_rentang_kustom_terbalik_ditolak(): void
    {
        $this->actingAs($this->makeUser(User::ROLE_PETUGAS))
            ->get(route('reports.index', ['periode' => 'custom', 'dari' => '2026-12-09', 'sampai' => '2026-12-01']))
            ->assertSessionHasErrors('sampai');
    }

    public function test_rentang_kustom_tanpa_tanggal_ditolak(): void
    {
        $this->actingAs($this->makeUser(User::ROLE_PETUGAS))
            ->get(route('reports.index', ['periode' => 'custom']))
            ->assertSessionHasErrors(['dari', 'sampai']);
    }

    public function test_periode_tak_dikenal_ditolak(): void
    {
        $this->actingAs($this->makeUser(User::ROLE_PETUGAS))
            ->get(route('reports.index', ['periode' => 'minggu_depan']))
            ->assertSessionHasErrors('periode');
    }

    public function test_ringkasan_denda_dihitung_pada_bulan_pengembalian(): void
    {
        $data = $this->seedActivity();
        $buku = $this->makeBook('Denda Buku');

        // Dipinjam November, kembali Desember dengan denda lunas 3.000.
        $this->makeFine($this->makeLoan($data['ani'], '2026-11-25', '2026-12-02', '2026-12-05', [$buku]), 3, 'lunas');
        // Kembali November, denda belum lunas 5.000 (di luar periode bulan ini).
        $this->makeFine($this->makeLoan($data['budi'], '2026-11-01', '2026-11-08', '2026-11-13', [$buku]), 5);

        $staff = $this->makeUser(User::ROLE_PETUGAS);

        $this->actingAs($staff)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Rp3.000')
            ->assertDontSee('Rp5.000');

        $this->actingAs($staff)
            ->get(route('reports.index', ['periode' => 'tahun_ini']))
            ->assertOk()
            ->assertSee('Rp8.000');
    }

    // ---- Ekspor CSV ----

    public function test_ekspor_buku_berisi_bom_header_dan_urutan(): void
    {
        $this->seedActivity();

        $response = $this->actingAs($this->makeUser(User::ROLE_PETUGAS))
            ->get(route('reports.export', ['type' => 'buku']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('laporan-buku-2026-12-01_2026-12-09.csv', $response->headers->get('Content-Disposition'));

        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Peringkat,Judul,Penulis,Kategori,"Jumlah dipinjam"', $csv);
        $this->assertLessThan(strpos($csv, 'Atlas'), strpos($csv, 'Bumi Manusia'));
        $this->assertLessThan(strpos($csv, 'Cosmos'), strpos($csv, 'Atlas'));
    }

    public function test_ekspor_menetralkan_rumus_di_sel_teks(): void
    {
        $member = $this->makeMember('=HYPERLINK("http://x.test")');
        $this->makeLoan($member, '2026-12-03', '2026-12-10', null, [$this->makeBook('Apa Saja')]);

        $csv = $this->actingAs($this->makeUser(User::ROLE_PETUGAS))
            ->get(route('reports.export', ['type' => 'anggota']))
            ->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }

    public function test_ekspor_denda_rinci(): void
    {
        $data = $this->seedActivity();
        $this->makeFine($this->makeLoan($data['ani'], '2026-11-25', '2026-12-02', '2026-12-05', [$this->makeBook('Telat')]), 3);

        $csv = $this->actingAs($this->makeUser(User::ROLE_PETUGAS))
            ->get(route('reports.export', ['type' => 'denda']))
            ->streamedContent();

        $this->assertStringContainsString('Ani Wijaya', $csv);
        $this->assertStringContainsString('2026-12-05', $csv);
        $this->assertStringContainsString('belum_lunas', $csv);
    }

    public function test_jenis_ekspor_tak_dikenal_404(): void
    {
        $this->actingAs($this->makeUser(User::ROLE_PETUGAS))
            ->get('/laporan/ekspor/rahasia')
            ->assertNotFound();
    }

    // ---- Dashboard ----

    public function test_dashboard_staf_menampilkan_angka_terlambat_dan_sorotan(): void
    {
        $data = $this->seedActivity();
        // Terlambat: jatuh tempo 8 Des, belum kembali.
        $this->makeLoan($data['ani'], '2026-12-01', '2026-12-08', null, [$this->makeBook('Buku Telat')]);

        $this->actingAs($this->makeUser(User::ROLE_PETUGAS, 'Petugas Satu'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Petugas Satu')
            ->assertSee('Perlu perhatian')
            ->assertSee('Ani Wijaya')
            ->assertSee('1 hari')
            ->assertSeeInOrder(['Buku terpopuler', 'Bumi Manusia']);
    }

    public function test_dashboard_staf_kosong_tidak_error(): void
    {
        $this->actingAs($this->makeUser(User::ROLE_ADMIN))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tidak ada peminjaman terlambat.')
            ->assertSee('Belum ada data pada periode ini.');
    }

    public function test_dashboard_anggota_hanya_melihat_data_sendiri(): void
    {
        $data = $this->seedActivity();

        $this->actingAs($data['budi']->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Buku sedang dipinjam')
            ->assertSee('2026-12-12')
            ->assertDontSee('Perlu perhatian')
            ->assertDontSee('Anggota aktif');
    }

    public function test_dashboard_anggota_menampilkan_peringatan_denda(): void
    {
        $data = $this->seedActivity();
        $this->makeFine($this->makeLoan($data['ani'], '2026-11-25', '2026-12-02', '2026-12-05', [$this->makeBook('Telat')]), 4);

        $this->actingAs($data['ani']->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rp4.000')
            ->assertSee('denda belum lunas');
    }

    public function test_dashboard_akun_anggota_tanpa_profil_tidak_error(): void
    {
        $this->actingAs($this->makeUser(User::ROLE_ANGGOTA))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('belum memiliki profil anggota');
    }
}
