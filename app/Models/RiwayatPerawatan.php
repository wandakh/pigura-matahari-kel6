<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatPerawatan extends Model
{
    protected $table = 'riwayat_perawatan';

    public $timestamps = false;

    protected $fillable = [
        'jadwal_id', 'dikonfirmasi_oleh', 'tanggal_dilaksanakan', 'catatan'
    ];
}
