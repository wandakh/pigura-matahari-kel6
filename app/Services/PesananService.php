<?php

namespace App\Services;

use App\Models\DetailPesanan;
use App\Models\ModelPigura;
use App\Models\Pesanan;
use App\Models\PiguraStandar;
use App\Models\Promosi;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika pesanan & pembayaran yang dipakai bersama.
 * Stok dan perpindahan status penting dikerjakan PROSEDUR DATABASE (sp_terima_pesanan, sp_batalkan_pesanan):
 * aplikasi cukup memanggilnya, bukan menghitung stok sendiri.
 * Aturan yang belum disepakati tim dijadikan konstanta di sini supaya gampang diubah.
 */
class PesananService
{
    /** Pesanan boleh diserahkan ke pelanggan hanya jika sisa tagihan 0. Ubah ke false bila tim memutuskan lain. */
    public const WAJIB_LUNAS_SEBELUM_PENYERAHAN = true;

    /** DP pertama minimal sekian persen dari total. Ubah ke 0 untuk mematikan aturan ini. */
    public const DP_MINIMAL_PERSEN = 25;

    /** Status yang boleh menerima pembayaran. */
    public const STATUS_BISA_BAYAR = ['diterima', 'menunggu_bahan', 'dikerjakan', 'selesai'];

    /** Status yang boleh dibatalkan staf (sama dengan yang diizinkan sp_batalkan_pesanan). */
    public const STATUS_BISA_DIBATALKAN = ['menunggu_konfirmasi', 'menunggu_bahan', 'diterima'];

    /**
     * Perpindahan status manual setelah diterima (konfirmasi dan pembatalan punya aksi sendiri lewat prosedur).
     * Pesanan standar yang 'menunggu_bahan' karena stok kurang TIDAK boleh dilompati: harus diterima ulang lewat prosedur.
     */
    public function transisiTersedia(Pesanan $pesanan): array
    {
        $standar = $pesanan->jenis === 'standar';

        return match ($pesanan->status) {
            'diterima'       => $standar ? ['dikerjakan', 'selesai'] : ['menunggu_bahan', 'dikerjakan'],
            'menunggu_bahan' => $standar ? [] : ['dikerjakan'],
            'dikerjakan'     => ['selesai'],
            default          => [],
        };
    }

    /** Baris dari view v_pesanan_tagihan: pesanan_id, no_nota, status, total_harga, total_dibayar (hanya terverifikasi), sisa_tagihan. */
    public function tagihan(int $pesananId): ?object
    {
        return DB::table('v_pesanan_tagihan')->where('pesanan_id', $pesananId)->first();
    }

    public function minimalDp(float $total): float
    {
        return self::DP_MINIMAL_PERSEN > 0 ? (float) ceil($total * self::DP_MINIMAL_PERSEN / 100) : 0.0;
    }

    /**
     * Harga satuan dihitung di server (bukan dari input form), lalu disimpan sebagai snapshot di detail_pesanan:
     * standar = harga model_pigura + biaya ukuran pigura_standar, custom = harga model_pigura.
     * Bila promosi aktif dipilih dan memenuhi syarat item, potongan langsung diterapkan di sini.
     */
    public function hargaSatuan(string $jenis, array $item, ?Promosi $promosi = null): float
    {
        $hargaModel = (float) ModelPigura::findOrFail($item['model_id'])->harga;
        $hargaDasar = $hargaModel;

        if ($jenis === 'standar') {
            $hargaUkuran = (float) PiguraStandar::findOrFail($item['pigura_standar_id'])->harga;
            $hargaDasar = $hargaModel + $hargaUkuran;
        }

        if ($promosi) {
            $potongan = $promosi->hitungPotonganSatuan($hargaDasar, $jenis, (int) $item['model_id']);
            return max(0.0, round($hargaDasar - $potongan, 2));
        }

        return $hargaDasar;
    }

    /**
     * Menyimpan pesanan (status awal menunggu_konfirmasi) + detail dalam satu transaksi.
     * Format nomor nota: PM-YYYYMMDD-0001. Untuk pesanan toko, panggil terima() setelah ini.
     */
    public function simpan(array $header, array $items, string $asal): Pesanan
    {
        $jenis = $header['jenis'];
        $promosi = ! empty($header['promosi_id'])
            ? Promosi::sedangBerlaku()->find((int) $header['promosi_id'])
            : null;
        $baris = [];

        foreach ($items as $it) {
            $baris[] = [
                'model_id'          => $it['model_id'],
                'warna_id'          => $it['warna_id'],
                'pigura_standar_id' => $jenis === 'standar' ? $it['pigura_standar_id'] : null,
                'jenis_bingkai'     => $it['jenis_bingkai'] ?? null,
                'panjang_cm'        => $jenis === 'custom' ? ($it['panjang_cm'] ?? null) : null,
                'lebar_cm'          => $jenis === 'custom' ? ($it['lebar_cm'] ?? null) : null,
                'jumlah'            => (int) $it['jumlah'],
                'harga_satuan'      => $this->hargaSatuan($jenis, $it, $promosi),
            ];
        }

        for ($coba = 1; ; $coba++) {
            try {
                return DB::transaction(function () use ($header, $baris, $asal, $promosi) {
                    $pesanan = new Pesanan();
                    $pesanan->forceFill([
                        'no_nota'          => $this->buatNoNota(),
                        'pelanggan_id'     => $header['pelanggan_id'],
                        'promosi_id'       => $promosi?->id,
                        'jenis'            => $header['jenis'],
                        'asal'             => $asal,
                        'status'           => 'menunggu_konfirmasi',
                        'tanggal_pesan'    => today()->toDateString(),
                        'target_selesai'   => $header['target_selesai'] ?? null,
                        'catatan_khusus'   => $header['catatan_khusus'] ?? null,
                        'kontak_dihubungi' => $header['kontak_dihubungi'] ?? null,
                    ])->save();

                    foreach ($baris as $b) {
                        $detail = new DetailPesanan();
                        $detail->forceFill($b + ['pesanan_id' => $pesanan->id])->save();
                    }

                    return $pesanan;
                });
            } catch (UniqueConstraintViolationException $e) {
                // dua pesanan dibuat bersamaan dan nomor notanya kembar: coba lagi dengan nomor berikutnya
                if ($coba >= 5) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Karyawan menerima pesanan (prosedur database): stok pigura standar dipotong dan status jadi 'diterima',
     * atau jadi 'menunggu_bahan' bila stok kurang (tidak ditolak). Mengembalikan status akhir.
     * Prosedur ini memakai transaksinya sendiri, jadi JANGAN dipanggil di dalam DB::transaction.
     */
    public function terima(int $pesananId, int $karyawanId): string
    {
        DB::statement('CALL sp_terima_pesanan(?, ?)', [$pesananId, $karyawanId]);

        return (string) DB::table('pesanan')->where('id', $pesananId)->value('status');
    }

    /** Pembatalan lewat prosedur: stok pigura standar dikembalikan bila pesanan sudah 'diterima'. Juga transaksi sendiri. */
    public function batalkan(int $pesananId): void
    {
        DB::statement('CALL sp_batalkan_pesanan(?)', [$pesananId]);
    }

    /**
     * Validasi nominal pembayaran terhadap tagihan (view hanya menghitung yang terverifikasi).
     * Trigger database tetap jadi pagar terakhir untuk total; ini supaya pesan galatnya jelas per kolom.
     */
    public function periksaNominal(object $tagihan, string $jenis, float $nominal, int $pesananId): void
    {
        $nominal = round($nominal, 2);
        $sisa = round((float) $tagihan->sisa_tagihan, 2);
        $total = round((float) $tagihan->total_harga, 2);
        $aktif = DB::table('pembayaran')->where('pesanan_id', $pesananId)->where('status', '<>', 'ditolak');

        if ((clone $aktif)->where('status', 'menunggu_verifikasi')->exists()) {
            throw ValidationException::withMessages(['pembayaran' => 'Masih ada pembayaran yang menunggu verifikasi untuk pesanan ini.']);
        }

        if ($nominal > $sisa) {
            throw ValidationException::withMessages(['nominal' => 'Nominal melebihi sisa tagihan (Rp ' . number_format($sisa, 0, ',', '.') . ').']);
        }

        if ($jenis === 'dp') {
            if ($aktif->exists()) {
                throw ValidationException::withMessages(['jenis' => 'DP hanya untuk pembayaran pertama. Gunakan pelunasan.']);
            }
            $minimal = $this->minimalDp($total);
            if ($nominal < $minimal) {
                throw ValidationException::withMessages(['nominal' => 'DP minimal Rp ' . number_format($minimal, 0, ',', '.') . ' (' . self::DP_MINIMAL_PERSEN . '% dari total).']);
            }
        } elseif ($nominal !== $sisa) {
            throw ValidationException::withMessages(['nominal' => 'Pelunasan harus sama dengan sisa tagihan (Rp ' . number_format($sisa, 0, ',', '.') . ').']);
        }
    }

    private function buatNoNota(): string
    {
        $awalan = 'PM-' . now()->format('Ymd') . '-';
        $terakhir = DB::table('pesanan')->where('no_nota', 'like', $awalan . '%')->max('no_nota');
        $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $awalan . str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }
}
