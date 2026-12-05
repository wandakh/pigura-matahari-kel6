<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PiguraStandar extends Model
{
    protected $table = 'pigura_standar';

    public $timestamps = false;

    protected $fillable = [
        'ukuran', 'harga', 'stok', 'batas_minimum'
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function detailPesanan(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\DetailPesanan::class, 'pigura_standar_id');
    }

    // --- Relasi (tools/add_relations.php) ---
    public function detailPo(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\DetailPo::class, 'pigura_standar_id');
    }
}
