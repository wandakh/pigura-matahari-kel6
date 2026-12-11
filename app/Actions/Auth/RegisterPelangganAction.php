<?php

namespace App\Actions\Auth;

use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegisterPelangganAction
{
    /**
     * @param  array{nama: string, username: string, email: string, password: string, no_hp?: ?string, alamat?: ?string}  $data
     */
    public function handle(array $data): User
    {
        // users dan pelanggan dibuat dalam satu transaksi agar tidak ada akun pelanggan tanpa profil.
        return DB::transaction(function () use ($data): User {
            $user = new User([
                'nama' => $data['nama'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            $user->role = 'pelanggan';
            $user->aktif = true;
            $user->save();

            $pelanggan = new Pelanggan([
                'sumber_info_id' => null,
                'nama' => $data['nama'],
                'jenis' => 'individu',
                'no_hp' => $data['no_hp'] ?? null,
                'alamat' => $data['alamat'] ?? null,
            ]);
            $pelanggan->user_id = $user->id;
            $pelanggan->save();

            return $user;
        });
    }
}
