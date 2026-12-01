<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPesanan extends Model
{
    protected $table = 'detail_pesanan';

    public $timestamps = false;

    protected $fillable = [
        'pesanan_id', 'model_id', 'warna_id', 'pigura_standar_id', 'jenis_bingkai', 'panjang_cm', 'lebar_cm', 'jumlah', 'harga_satuan'
    ];
}
