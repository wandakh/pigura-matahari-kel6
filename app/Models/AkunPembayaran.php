<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Rekening bank / gambar QRIS toko (tabel akun_pembayaran, tabel baru di skema final).
class AkunPembayaran extends Model
{
    protected $table = 'akun_pembayaran';

    protected $fillable = ['metode', 'atas_nama', 'nama_bank', 'no_rekening', 'gambar_qris'];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function pembayaran(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Pembayaran::class, 'akun_pembayaran_id');
    }
}
