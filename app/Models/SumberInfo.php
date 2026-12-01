<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SumberInfo extends Model
{
    protected $table = 'sumber_info';

    public $timestamps = false;

    protected $fillable = [
        'nama'
    ];
}
