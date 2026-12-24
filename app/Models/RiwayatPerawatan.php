<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatPerawatan extends Model
{
    protected $table = 'riwayat_perawatan';

    public $timestamps = false;

    protected $fillable = [
        'jadwal_id', 'dikonfirmasi_oleh', 'tanggal_dilaksanakan', 'catatan'
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function jadwal(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\JadwalPerawatan::class, 'jadwal_id');
    }

    public function pengonfirmasi(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'dikonfirmasi_oleh');
    }
}
