<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Promosi extends Model
{
    protected $table = 'promosi';

    public $timestamps = false;

    protected $fillable = [
        'judul', 'isi', 'jenis_potongan', 'nilai_potongan', 'berlaku_untuk', 'model_id', 'mulai', 'selesai',
    ];

    protected $casts = [
        'aktif'          => 'boolean',
        'nilai_potongan' => 'float',
    ];

    public function pembuat(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'dibuat_oleh');
    }

    public function modelPigura(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\ModelPigura::class, 'model_id');
    }

    public function pesanan(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Pesanan::class, 'promosi_id');
    }

    public function scopeSedangBerlaku(Builder $query): Builder
    {
        $hariIni = today()->toDateString();

        return $query->where('aktif', true)
            ->where(fn ($q) => $q->whereNull('mulai')->orWhere('mulai', '<=', $hariIni))
            ->where(fn ($q) => $q->whereNull('selesai')->orWhere('selesai', '>=', $hariIni));
    }

    public function berlakuUntukItem(string $jenisPesanan, int $modelId): bool
    {
        if ((float) $this->nilai_potongan <= 0) {
            return false;
        }
        if ($this->berlaku_untuk !== 'semua' && $this->berlaku_untuk !== $jenisPesanan) {
            return false;
        }
        if ($this->model_id !== null && (int) $this->model_id !== $modelId) {
            return false;
        }

        return true;
    }

    public function hitungPotonganSatuan(float $hargaDasar, string $jenisPesanan, int $modelId): float
    {
        if (! $this->berlakuUntukItem($jenisPesanan, $modelId) || $hargaDasar <= 0) {
            return 0.0;
        }

        $nilai = (float) $this->nilai_potongan;
        $potongan = $this->jenis_potongan === 'persen'
            ? round($hargaDasar * ($nilai / 100), 2)
            : $nilai;

        return min($hargaDasar, max(0.0, round($potongan, 2)));
    }

    public function labelPotongan(): string
    {
        $nilai = (float) $this->nilai_potongan;
        if ($nilai <= 0) {
            return 'Info Promo';
        }
        if ($this->jenis_potongan === 'persen') {
            $persen = rtrim(rtrim(number_format($nilai, 2, ',', '.'), '0'), ',');
            return 'Diskon ' . $persen . '%';
        }

        return 'Potongan Rp ' . number_format($nilai, 0, ',', '.') . ' / pcs';
    }

    public function labelCakupan(): string
    {
        $jenis = match ($this->berlaku_untuk) {
            'standar' => 'Bingkai Standar',
            'custom'  => 'Bingkai Custom',
            default   => 'Semua Jenis Bingkai',
        };

        $model = $this->modelPigura ? 'Khusus ' . $this->modelPigura->nama : 'Semua Model';

        return $jenis . ' · ' . $model;
    }
}
