<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalPerawatan extends Model
{
    protected $table = 'jadwal_perawatan';

    public $timestamps = false;

    protected $fillable = [
        'tugas', 'interval_hari', 'tanggal_berikutnya', 'aktif'
    ];
}
