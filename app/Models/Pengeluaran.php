<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengeluaran extends Model
{
    protected $table = 'pengeluaran';

    public $timestamps = false;

    protected $fillable = [
        'dicatat_oleh', 'karyawan_id', 'kategori', 'tanggal', 'nominal', 'keterangan'
    ];
}
