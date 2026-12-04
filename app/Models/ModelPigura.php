<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModelPigura extends Model
{
    protected $table = 'model_pigura';

    public $timestamps = false;

    protected $fillable = [
        'nama', 'deskripsi', 'foto', 'harga', 'aktif'
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function warna(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\WarnaPigura::class, 'model_id');
    }

    public function detailPesanan(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\DetailPesanan::class, 'model_id');
    }
}
