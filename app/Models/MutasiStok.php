<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';

    public $timestamps = false;

    protected $fillable = [
        'bahan_baku_id', 'pigura_standar_id', 'jenis', 'jumlah', 'sumber', 'detail_penerimaan_id', 'detail_pesanan_id', 'dicatat_oleh', 'tanggal', 'catatan'
    ];
}
