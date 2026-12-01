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
}
