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
}
