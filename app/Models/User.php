<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    // Tabel users hanya memiliki created_at, tanpa updated_at
    const UPDATED_AT = null;

    protected $fillable = [
        'nama',
        'username',
        'password',
        'role', // 'pemilik' | 'karyawan' | 'pelanggan'
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'created_at' => 'datetime',
        ];
    }

    public function pelanggan()
    {
        return $this->hasOne(Pelanggan::class, 'user_id');
    }
}