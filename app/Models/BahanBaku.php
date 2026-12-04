<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BahanBaku extends Model
{
    protected $table = 'bahan_baku';

    public $timestamps = false;

    protected $fillable = [
        'nama', 'satuan', 'stok', 'batas_minimum'
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function detailPo(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\DetailPo::class, 'bahan_baku_id');
    }

    public function mutasiStok(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\MutasiStok::class, 'bahan_baku_id');
    }
}
