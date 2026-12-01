<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModelPigura extends Model
{
    protected $table = 'model_pigura';

    public $timestamps = false;

    protected $fillable = [
        'nama', 'deskripsi', 'foto', 'harga', 'aktif'
    ];
}
