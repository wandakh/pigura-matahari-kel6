<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promosi extends Model
{
    protected $table = 'promosi';

    public $timestamps = false;

    protected $fillable = [
        'judul', 'isi', 'mulai', 'selesai',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    // --- Relasi (tools/add_relations.php) ---
    public function pembuat(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'dibuat_oleh');
    }
}
