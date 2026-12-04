<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';

    public $timestamps = false;

    protected $fillable = [
        'bahan_baku_id', 'pigura_standar_id', 'jenis', 'jumlah', 'sumber', 'detail_penerimaan_id', 'detail_pesanan_id', 'dicatat_oleh', 'tanggal', 'catatan'
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function bahanBaku(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\BahanBaku::class, 'bahan_baku_id');
    }

    public function piguraStandar(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\PiguraStandar::class, 'pigura_standar_id');
    }

    public function detailPenerimaan(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\DetailPenerimaan::class, 'detail_penerimaan_id');
    }

    public function detailPesanan(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\DetailPesanan::class, 'detail_pesanan_id');
    }

    public function pencatat(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'dicatat_oleh');
    }
}
