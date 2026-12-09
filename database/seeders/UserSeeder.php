<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Akun contoh untuk development. Password semua akun: "password".
     * Jangan dipakai di lingkungan produksi.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@libmanage.test'],
            ['name' => 'Admin LibManage', 'password' => 'password', 'role' => User::ROLE_ADMIN]
        );

        User::updateOrCreate(
            ['email' => 'petugas@libmanage.test'],
            ['name' => 'Petugas Perpustakaan', 'password' => 'password', 'role' => User::ROLE_PETUGAS]
        );

        $anggota = [
            ['Budi Santoso', 'budi@libmanage.test', 'MBR-0001', '081234567001'],
            ['Siti Rahma', 'siti@libmanage.test', 'MBR-0002', '081234567002'],
            ['Andi Pratama', 'andi@libmanage.test', 'MBR-0003', '081234567003'],
        ];

        foreach ($anggota as [$name, $email, $code, $phone]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => 'password', 'role' => User::ROLE_ANGGOTA]
            );

            Member::updateOrCreate(
                ['member_code' => $code],
                [
                    'user_id' => $user->id,
                    'phone' => $phone,
                    'address' => 'Alamat contoh untuk ' . $name,
                    'status' => 'aktif',
                    'joined_at' => now()->toDateString(),
                ]
            );
        }
    }
}
