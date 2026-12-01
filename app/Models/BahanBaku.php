<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BahanBaku extends Model
{
    protected $table = 'bahan_baku';

    public $timestamps = false;

    protected $fillable = [
        'nama', 'satuan', 'stok', 'batas_minimum'
    ];
}
