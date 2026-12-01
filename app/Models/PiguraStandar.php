<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PiguraStandar extends Model
{
    protected $table = 'pigura_standar';

    public $timestamps = false;

    protected $fillable = [
        'ukuran', 'harga', 'stok', 'batas_minimum'
    ];
}
