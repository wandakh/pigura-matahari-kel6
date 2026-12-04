<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pelanggan extends Model
{
    protected $table = 'pelanggan';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'sumber_info_id',
        'nama',
        'jenis',
        'no_hp',
        'alamat',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sumberInfo()
    {
        return $this->belongsTo(SumberInfo::class, 'sumber_info_id');
    }

    // --- Relasi (tools/add_relations.php) ---
    public function pesanan(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Pesanan::class, 'pelanggan_id');
    }
}
