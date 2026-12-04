<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    public $timestamps = false;

    protected $fillable = [
        'pesanan_id', 'dicatat_oleh', 'jenis', 'nominal', 'tanggal'
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function pesanan(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\Pesanan::class, 'pesanan_id');
    }

    public function pencatat(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'dicatat_oleh');
    }
}
