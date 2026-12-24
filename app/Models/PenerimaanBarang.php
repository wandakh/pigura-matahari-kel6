<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenerimaanBarang extends Model
{
    protected $table = 'penerimaan_barang';

    public $timestamps = false;

    protected $fillable = [
        'po_id', 'diterima_oleh', 'tanggal_terima'
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function purchaseOrder(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\PurchaseOrder::class, 'po_id');
    }

    public function penerima(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'diterima_oleh');
    }

    public function detail(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\DetailPenerimaan::class, 'penerimaan_id');
    }
}
