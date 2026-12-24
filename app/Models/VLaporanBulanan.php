<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VLaporanBulanan extends Model
{
    protected $table = 'v_laporan_bulanan';
    protected $primaryKey = 'bulan';
    public $incrementing = false;
    public $timestamps = false;
}