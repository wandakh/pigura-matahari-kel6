<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WarnaPigura extends Model
{
    protected $table = 'warna_pigura';

    public $timestamps = false;

    protected $fillable = [
        'model_id', 'nama_warna'
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function modelPigura(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\ModelPigura::class, 'model_id');
    }

    public function detailPesanan(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\DetailPesanan::class, 'warna_id');
    }
}
