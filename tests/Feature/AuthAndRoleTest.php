<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, ?string $email = null): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Uji',
            'email' => $email ?? $role . '@uji.test',
            'password' => 'password',
            'role' => $role,
        ]);
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_setiap_role_bisa_login_dan_melihat_dashboard(): void
    {
        foreach ([User::ROLE_ADMIN, User::ROLE_PETUGAS, User::ROLE_ANGGOTA] as $role) {
            $user = $this->makeUser($role);

            $this->post(route('login.attempt'), [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route('dashboard'));

            $this->get(route('dashboard'))->assertOk()->assertSee($user->name);

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $user = $this->makeUser(User::ROLE_ANGGOTA);

        $this->from(route('login'))
            ->post(route('login.attempt'), ['email' => $user->email, 'password' => 'salah'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_anggota_nonaktif_tidak_bisa_login(): void
    {
        $user = $this->makeUser(User::ROLE_ANGGOTA);
        Member::create([
            'user_id' => $user->id,
            'member_code' => 'MBR-0001',
            'status' => 'nonaktif',
        ]);

        $this->post(route('login.attempt'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_middleware_role_membatasi_akses(): void
    {
        Route::middleware(['web', 'auth', 'role:admin,petugas'])
            ->get('/_uji/staff', fn () => 'ok')
            ->name('uji.staff');

        $this->actingAs($this->makeUser(User::ROLE_ANGGOTA))->get('/_uji/staff')->assertForbidden();
        $this->actingAs($this->makeUser(User::ROLE_PETUGAS))->get('/_uji/staff')->assertOk();
        $this->actingAs($this->makeUser(User::ROLE_ADMIN))->get('/_uji/staff')->assertOk();
    }

    public function test_pendaftaran_membuat_user_anggota_dan_profil_member(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Calon Anggota',
            'email' => 'calon@uji.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'phone' => '08123456789',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'calon@uji.test')->firstOrFail();

        $this->assertSame(User::ROLE_ANGGOTA, $user->role);
        $this->assertNotNull($user->member);
        $this->assertSame('MBR-0001', $user->member->member_code);
        $this->assertAuthenticatedAs($user);
    }

    public function test_pendaftaran_tidak_bisa_memilih_role(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Nakal',
            'email' => 'nakal@uji.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'admin',
        ]);

        $this->assertSame(User::ROLE_ANGGOTA, User::where('email', 'nakal@uji.test')->value('role'));
    }
}
