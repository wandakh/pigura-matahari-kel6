<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AkunPembayaran extends Model
{
    protected $table = 'akun_pembayaran';

    protected $fillable = [
        'metode',
        'nama_bank',
        'no_rekening',
        'atas_nama',
        'gambar_qris',
        'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'akun_pembayaran_id');
    }
}