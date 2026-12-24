<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VPengingatPerawatan extends Model
{
    protected $table = 'v_pengingat_perawatan';
    protected $primaryKey = 'id';
    public $incrementing = false;
    public $timestamps = false;
}