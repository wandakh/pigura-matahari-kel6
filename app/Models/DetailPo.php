<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPo extends Model
{
    protected $table = 'detail_po';

    public $timestamps = false;

    protected $fillable = [
        'po_id', 'bahan_baku_id', 'jumlah', 'harga_kesepakatan'
    ];

   
    public function purchaseOrder(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\PurchaseOrder::class, 'po_id');
    }

    public function bahanBaku(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\BahanBaku::class, 'bahan_baku_id');
    }

    public function detailPenerimaan(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\DetailPenerimaan::class, 'detail_po_id');
    }

    // --- Relasi (tools/add_relations.php) ---
    public function piguraStandar(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\PiguraStandar::class, 'pigura_standar_id');
    }
}
