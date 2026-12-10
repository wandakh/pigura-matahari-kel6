<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $fillable = [
        'jenis',
        'metode',
        'nominal',
        'tanggal',
        'akun_pembayaran_id',
        'no_referensi',
        'catatan',
    ];

    protected $casts = [
        'nominal'           => 'decimal:2',
        'tanggal'           => 'datetime',
        'diverifikasi_pada' => 'datetime',
    ];

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function akunPembayaran(): BelongsTo
    {
        return $this->belongsTo(AkunPembayaran::class, 'akun_pembayaran_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    // --- Relasi (tools/add_relations.php) ---
    public function pembuat(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'dibuat_oleh');
    }

    public function pemverifikasi(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'diverifikasi_oleh');
    }
}
