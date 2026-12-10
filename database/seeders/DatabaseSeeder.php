<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedUser('pemilik', 'Pemilik Pigura Matahari', 'pemilik');
        $this->seedUser('karyawan1', 'Staf Toko 1', 'karyawan');
        $userPelanggan = $this->seedUser('pelanggan1', 'Budi Santoso', 'pelanggan');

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

    // role sengaja tidak masuk $fillable User, jadi di-set eksplisit saat seeding.
    private function seedUser(string $username, string $nama, string $role): User
    {
        $user = User::firstOrNew(['username' => $username]);
        $user->nama = $nama;
        $user->password = 'password123';
        $user->role = $role;
        $user->aktif = true;
        $user->save();

        return $user;
    }
}
