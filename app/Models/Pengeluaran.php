<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengeluaran extends Model
{
    protected $table = 'pengeluaran';

    public $timestamps = false;

    protected $fillable = [
        'dicatat_oleh', 'karyawan_id', 'kategori', 'tanggal', 'nominal', 'keterangan'
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function pencatat(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'dicatat_oleh');
    }

    public function karyawan(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'karyawan_id');
    }
}
