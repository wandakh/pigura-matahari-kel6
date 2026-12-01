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
}
