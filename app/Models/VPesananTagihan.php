<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VPesananTagihan extends Model
{
    protected $table = 'v_pesanan_tagihan';
    protected $primaryKey = 'pesanan_id';
    public $incrementing = false;
    public $timestamps = false;
}