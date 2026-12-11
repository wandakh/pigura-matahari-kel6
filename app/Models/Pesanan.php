<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    public $timestamps = false;

    protected $fillable = [
        'jenis', 'tanggal_pesan', 'target_selesai', 'catatan_khusus', 'kontak_dihubungi', 'metode_penyerahan',
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function pelanggan(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\Pelanggan::class, 'pelanggan_id');
    }

    public function promosi(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\Promosi::class, 'promosi_id');
    }

    public function pencatat(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'dicatat_oleh');
    }

    public function detail(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\DetailPesanan::class, 'pesanan_id');
    }

    public function pembayaran(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Pembayaran::class, 'pesanan_id');
    }
    public function tagihan(): \Illuminate\Database\Eloquent\Relations\HasOne
{
    return $this->hasOne(VPesananTagihan::class, 'pesanan_id');
}
}
