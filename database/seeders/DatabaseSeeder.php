<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Pemilik
        User::updateOrCreate(
            ['username' => 'pemilik'],
            [
                'nama' => 'Pemilik Pigura Matahari',
                'password' => Hash::make('password123'),
                'role' => 'pemilik',
            ]
        );

        // 2. Akun Karyawan
        User::updateOrCreate(
            ['username' => 'karyawan1'],
            [
                'nama' => 'Staf Toko 1',
                'password' => Hash::make('password123'),
                'role' => 'karyawan',
            ]
        );

        // 3. Akun Pelanggan + Profil Pelanggan
        $userPelanggan = User::updateOrCreate(
            ['username' => 'pelanggan1'],
            [
                'nama' => 'Budi Santoso',
                'password' => Hash::make('password123'),
                'role' => 'pelanggan',
            ]
        );

        DB::table('pelanggan')->updateOrInsert(
            ['user_id' => $userPelanggan->id],
            [
                'nama' => 'Budi Santoso',
                'jenis' => 'individu',
                'no_hp' => '081234567890',
                'alamat' => 'Purwokerto',
            ]
        );
    }
}