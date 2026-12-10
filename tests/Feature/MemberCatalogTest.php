<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Member;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Prasyarat: paket anggota 2 (BookSearchService, model Book dengan relasi author/category/publisher)
 * dan route middleware 'role' dari paket auth sudah terpasang.
 */
class MemberCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, ?string $email = null): User
    {
        return User::forceCreate([
            'name' => ucfirst($role),
            'email' => $email ?? $role . '@example.test',
            'password' => bcrypt('password'),
            'role' => $role,
        ]);
    }

    private function memberFor(User $user, array $attrs = []): Member
    {
        return Member::forceCreate($attrs + [
            'user_id' => $user->id,
            'member_code' => 'MBR-' . str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'phone' => '08123456789',
            'address' => 'Banda Aceh',
            'status' => 'aktif',
        ]);
    }

    private function makeBook(string $title, Category $cat, Author $author, int $stock = 2): Book
    {
        return Book::forceCreate([
            'title' => $title,
            'isbn' => null,
            'author_id' => $author->id,
            'publisher_id' => Publisher::firstOrCreate(['name' => 'Bentang'])->id,
            'category_id' => $cat->id,
            'description' => 'Deskripsi ' . $title,
            'stock' => $stock,
        ]);
    }

    /** SESUAIKAN kolom `loans`/`loan_details` jika migrasi Anda berbeda (mis. kolom wajib lain). */
    private function makeLoan(Member $member, array $books, bool $returned = false): int
    {
        $loanId = DB::table('loans')->insertGetId([
            'member_id' => $member->id,
            'loan_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'returned_at' => $returned ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        foreach ($books as $book) {
            DB::table('loan_details')->insert([
                'loan_id' => $loanId, 'book_id' => $book->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $loanId;
    }

    private function memberPayload(array $override = []): array
    {
        return $override + [
            'name' => 'Siti Aminah',
            'email' => 'Siti@Example.test',
            'phone' => '0812-3456-789',
            'address' => 'Indrapuri, Aceh Besar',
            'status' => 'aktif',
        ];
    }

    // ---- CRUD anggota ----

    public function test_only_staff_can_manage_members(): void
    {
        $this->get(route('members.index'))->assertRedirect();
        $this->actingAs($this->user('anggota'))->get(route('members.index'))->assertForbidden();
        $this->actingAs($this->user('petugas'))->get(route('members.index'))->assertOk();
    }

    public function test_staff_creates_member_with_user_code_and_generated_password(): void
    {
        $response = $this->actingAs($this->user('petugas'))->post(route('members.store'), $this->memberPayload());

        $user = User::where('email', 'siti@example.test')->firstOrFail();
        $member = Member::where('user_id', $user->id)->firstOrFail();

        $this->assertSame('anggota', $user->role);
        $this->assertSame('MBR-0001', $member->member_code);
        $this->assertSame('aktif', $member->status);
        $response->assertRedirect(route('members.show', $member));
        $response->assertSessionHas('generated_password');
        $this->assertTrue(Hash::check(session('generated_password'), $user->password));
    }

    public function test_second_member_gets_next_code(): void
    {
        $staff = $this->user('admin');
        $this->actingAs($staff)->post(route('members.store'), $this->memberPayload(['email' => 'a@example.test']));
        $this->actingAs($staff)->post(route('members.store'), $this->memberPayload(['email' => 'b@example.test']));

        $this->assertSame(['MBR-0001', 'MBR-0002'], Member::orderBy('id')->pluck('member_code')->all());
    }

    public function test_duplicate_email_and_bad_phone_are_rejected(): void
    {
        $staff = $this->user('admin');
        $this->actingAs($staff)->post(route('members.store'), $this->memberPayload(['email' => 'admin@example.test']))
            ->assertSessionHasErrors('email');
        $this->actingAs($staff)->post(route('members.store'), $this->memberPayload(['phone' => 'abc']))
            ->assertSessionHasErrors('phone');
    }

    public function test_update_changes_user_and_member_and_can_reset_password(): void
    {
        $user = $this->user('anggota');
        $member = $this->memberFor($user);

        $this->actingAs($this->user('admin'))->put(route('members.update', $member), $this->memberPayload([
            'name' => 'Nama Baru', 'email' => 'anggota@example.test', 'phone' => '0899999999', 'password' => 'rahasia123',
        ]))->assertRedirect(route('members.show', $member));

        $user->refresh();
        $member->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('0899999999', $member->phone);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_toggle_deactivates_and_reactivates(): void
    {
        $member = $this->memberFor($this->user('anggota'));
        $staff = $this->user('petugas');

        $this->actingAs($staff)->patch(route('members.toggle', $member))->assertSessionHas('success');
        $this->assertSame('nonaktif', $member->fresh()->status);

        $this->actingAs($staff)->patch(route('members.toggle', $member));
        $this->assertSame('aktif', $member->fresh()->status);
    }

    public function test_search_and_status_filter(): void
    {
        $a = $this->user('anggota', 'budi@example.test');
        $a->forceFill(['name' => 'Budi Santoso'])->save();
        $this->memberFor($a);
        $b = $this->user('anggota', 'citra@example.test');
        $b->forceFill(['name' => 'Citra Dewi'])->save();
        $this->memberFor($b, ['status' => 'nonaktif']);
        $staff = $this->user('petugas');

        $names = fn ($r) => $r->viewData('members')->pluck('user_name')->all();

        $this->assertSame(['Budi Santoso'], $names($this->actingAs($staff)->get(route('members.index', ['q' => 'budi']))));
        $this->assertSame(['Citra Dewi'], $names($this->actingAs($staff)->get(route('members.index', ['status' => 'inactive']))));
    }

    public function test_member_without_history_is_deleted_with_its_user_but_member_with_loans_is_protected(): void
    {
        $staff = $this->user('admin');
        $cat = Category::forceCreate(['name' => 'Novel']);
        $author = Author::forceCreate(['name' => 'Penulis']);
        $book = $this->makeBook('Buku', $cat, $author);

        $clean = $this->memberFor($this->user('anggota', 'clean@example.test'));
        $used = $this->memberFor($this->user('anggota', 'used@example.test'));
        $this->makeLoan($used, [$book], true);

        $this->actingAs($staff)->delete(route('members.destroy', $clean))->assertRedirect(route('members.index'));
        $this->assertModelMissing($clean);
        $this->assertDatabaseMissing('users', ['email' => 'clean@example.test']);

        $this->actingAs($staff)->delete(route('members.destroy', $used))->assertSessionHas('error');
        $this->assertModelExists($used);
    }

    // ---- Katalog dan rekomendasi ----

    public function test_catalog_is_available_to_every_logged_in_user_and_searchable(): void
    {
        $cat = Category::forceCreate(['name' => 'Novel']);
        $author = Author::forceCreate(['name' => 'Penulis']);
        $this->makeBook('Laut Bercerita', $cat, $author);
        $this->makeBook('Bumi Manusia', $cat, $author);

        $this->get(route('catalog.index'))->assertRedirect();

        $titles = $this->actingAs($this->user('anggota'))->get(route('catalog.index', ['q' => 'laut']))
            ->assertOk()->viewData('books')->pluck('title')->all();
        $this->assertSame(['Laut Bercerita'], $titles);
    }

    public function test_catalog_recommends_by_history_and_skips_borrowed_books(): void
    {
        $novel = Category::forceCreate(['name' => 'Novel']);
        $sains = Category::forceCreate(['name' => 'Sains']);
        $author = Author::forceCreate(['name' => 'Penulis A']);
        $other = Author::forceCreate(['name' => 'Penulis B']);

        $borrowed = $this->makeBook('Novel Lama', $novel, $author);
        $sameCategory = $this->makeBook('Novel Baru', $novel, $other);
        $unrelated = $this->makeBook('Buku Sains', $sains, $other);

        $user = $this->user('anggota');
        $member = $this->memberFor($user);
        $this->makeLoan($member, [$borrowed], true);

        $ids = $this->actingAs($user)->get(route('catalog.index'))->viewData('recommended')->pluck('id')->all();

        $this->assertSame($sameCategory->id, $ids[0]);
        $this->assertNotContains($borrowed->id, $ids);
        // Buku sains belum pernah dipinjam siapa pun -> bukan kandidat populer, tidak ikut
        $this->assertNotContains($unrelated->id, $ids);
    }

    public function test_recommendations_are_hidden_when_searching_and_for_staff(): void
    {
        $cat = Category::forceCreate(['name' => 'Novel']);
        $author = Author::forceCreate(['name' => 'Penulis']);
        $this->makeBook('Buku', $cat, $author);

        $user = $this->user('anggota');
        $this->memberFor($user);

        $this->actingAs($user)->get(route('catalog.index', ['q' => 'buku']))->assertViewHas('recommended', fn ($r) => $r->isEmpty());
        $this->actingAs($this->user('petugas'))->get(route('catalog.index'))->assertViewHas('recommended', fn ($r) => $r->isEmpty());
    }

    public function test_catalog_detail_shows_reserve_button_only_for_member_when_out_of_stock(): void
    {
        if (!Route::has('reservations.store')) {
            $this->markTestSkipped('Paket anggota 4 (reservations.store) belum terpasang.');
        }

        $cat = Category::forceCreate(['name' => 'Novel']);
        $author = Author::forceCreate(['name' => 'Penulis']);
        $empty = $this->makeBook('Habis', $cat, $author, 0);
        $ready = $this->makeBook('Ada', $cat, $author, 3);
        $member = $this->user('anggota');

        $this->actingAs($member)->get(route('catalog.show', $empty))->assertOk()->assertSee('Reservasi buku ini');
        $this->actingAs($member)->get(route('catalog.show', $ready))->assertOk()->assertDontSee('Reservasi buku ini');
        $this->actingAs($this->user('petugas'))->get(route('catalog.show', $empty))->assertDontSee('Reservasi buku ini');
    }

    // ---- Profil ----

    public function test_profile_update_changes_name_and_member_contact(): void
    {
        $user = $this->user('anggota');
        $member = $this->memberFor($user);

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Nama Saya', 'email' => $user->email, 'phone' => '0811111111', 'address' => 'Alamat Baru',
        ])->assertRedirect(route('profile.show'));

        $this->assertSame('Nama Saya', $user->fresh()->name);
        $this->assertSame('0811111111', $member->fresh()->phone);
    }

    public function test_password_change_requires_correct_current_password(): void
    {
        $user = $this->user('anggota');
        $this->memberFor($user);
        $base = ['name' => $user->name, 'email' => $user->email];

        $this->actingAs($user)->put(route('profile.update'), $base + ['password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($user)->put(route('profile.update'), $base + ['current_password' => 'salah', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put(route('profile.update'), $base + ['current_password' => 'password', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
    }

    public function test_staff_without_member_profile_can_still_edit_profile(): void
    {
        $staff = $this->user('petugas');

        $this->actingAs($staff)->get(route('profile.edit'))->assertOk();
        $this->actingAs($staff)->put(route('profile.update'), ['name' => 'Petugas Baru', 'email' => $staff->email])
            ->assertRedirect(route('profile.show'));
        $this->assertSame('Petugas Baru', $staff->fresh()->name);
    }
}
