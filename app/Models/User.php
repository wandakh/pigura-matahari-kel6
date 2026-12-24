<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'nama',
        'username',
        'email',
        'password',
    ];

    protected $attributes = [
        'aktif' => true,
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'aktif' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function pelanggan()
    {
        return $this->hasOne(Pelanggan::class, 'user_id');
    }

    // --- Relasi (tools/add_relations.php) ---
    public function promosi(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Promosi::class, 'dibuat_oleh');
    }

    public function pesananDicatat(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Pesanan::class, 'dicatat_oleh');
    }

    public function pembayaranDicatat(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Pembayaran::class, 'dicatat_oleh');
    }

    public function purchaseOrder(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\PurchaseOrder::class, 'dibuat_oleh');
    }

    public function penerimaanBarang(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\PenerimaanBarang::class, 'diterima_oleh');
    }

    public function pengeluaranDicatat(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Pengeluaran::class, 'dicatat_oleh');
    }

    public function pengeluaranGaji(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Pengeluaran::class, 'karyawan_id');
    }


    public function riwayatPerawatan(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\RiwayatPerawatan::class, 'dikonfirmasi_oleh');
    }
    public function pembayaranDiverifikasi(): \Illuminate\Database\Eloquent\Relations\HasMany
{
    return $this->hasMany(Pembayaran::class, 'diverifikasi_oleh');
}

    // --- Relasi (tools/add_relations.php) ---
    public function pembayaranDibuat(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Pembayaran::class, 'dibuat_oleh');
    }
}
