<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPesanan extends Model
{
    protected $table = 'detail_pesanan';

    public $timestamps = false;

    protected $fillable = [
        'pesanan_id', 'model_id', 'warna_id', 'pigura_standar_id', 'jenis_bingkai', 'panjang_cm', 'lebar_cm', 'jumlah', 'harga_satuan'
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function pesanan(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\Pesanan::class, 'pesanan_id');
    }

    public function modelPigura(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\ModelPigura::class, 'model_id');
    }

    public function warna(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\WarnaPigura::class, 'warna_id');
    }

    public function piguraStandar(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\PiguraStandar::class, 'pigura_standar_id');
    }

    public function mutasiStok(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\MutasiStok::class, 'detail_pesanan_id');
    }
}
