<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    public $timestamps = false;

    protected $fillable = [
        'no_nota', 'pelanggan_id', 'dicatat_oleh', 'jenis', 'asal', 'status', 'tanggal_pesan', 'target_selesai', 'catatan_khusus', 'kontak_dihubungi', 'total_harga', 'metode_penyerahan', 'tgl_penyerahan'
    ];
}
