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
}
