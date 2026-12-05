<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    public $timestamps = false;

    protected $fillable = [
        'no_nota', 'pelanggan_id', 'dicatat_oleh', 'jenis', 'asal', 'status', 'tanggal_pesan', 'target_selesai', 'catatan_khusus', 'kontak_dihubungi', 'total_harga', 'metode_penyerahan', 'tgl_penyerahan'
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function pelanggan(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\Pelanggan::class, 'pelanggan_id');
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
