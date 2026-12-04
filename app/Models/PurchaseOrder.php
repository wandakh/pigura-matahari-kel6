<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    protected $table = 'purchase_order';

    public $timestamps = false;

    protected $fillable = [
        'no_po', 'distributor_id', 'dibuat_oleh', 'tanggal', 'jadwal_kirim', 'ekspedisi', 'status', 'catatan_distributor'
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function distributor(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\Distributor::class, 'distributor_id');
    }

    public function pembuat(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'dibuat_oleh');
    }

    public function detail(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\DetailPo::class, 'po_id');
    }

    public function penerimaan(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\PenerimaanBarang::class, 'po_id');
    }
}
