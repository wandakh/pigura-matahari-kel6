<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WarnaPigura extends Model
{
    protected $table = 'warna_pigura';

    public $timestamps = false;

    protected $fillable = [
        'model_id', 'nama_warna'
    ];
}
