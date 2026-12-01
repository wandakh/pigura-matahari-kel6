<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promosi extends Model
{
    protected $table = 'promosi';

    public $timestamps = false;

    protected $fillable = [
        'dibuat_oleh', 'judul', 'isi', 'mulai', 'selesai', 'aktif'
    ];
}
