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

    // --- Relasi (tools/add_relations.php) ---
    public function pelanggan(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Pelanggan::class, 'sumber_info_id');
    }
}
