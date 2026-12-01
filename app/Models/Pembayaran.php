<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    public $timestamps = false;

    protected $fillable = [
        'pesanan_id', 'dicatat_oleh', 'jenis', 'nominal', 'tanggal'
    ];
}
