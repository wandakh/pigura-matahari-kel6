<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VLaporanHarian extends Model
{
    protected $table = 'v_laporan_harian';
    protected $primaryKey = 'tanggal';
    public $incrementing = false;
    public $timestamps = false;
}