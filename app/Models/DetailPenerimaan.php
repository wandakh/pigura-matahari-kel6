<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPenerimaan extends Model
{
    protected $table = 'detail_penerimaan';

    public $timestamps = false;

    protected $fillable = [
        'penerimaan_id', 'detail_po_id', 'jumlah_diterima'
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function penerimaan(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\PenerimaanBarang::class, 'penerimaan_id');
    }

    public function detailPo(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\DetailPo::class, 'detail_po_id');
    }

    public function mutasiStok(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\MutasiStok::class, 'detail_penerimaan_id');
    }
}
