<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Distributor extends Model
{
    protected $table = 'distributor';

    public $timestamps = false;

    protected $fillable = [
        'nama', 'kontak', 'alamat'
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function purchaseOrder(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\PurchaseOrder::class, 'distributor_id');
    }
}
