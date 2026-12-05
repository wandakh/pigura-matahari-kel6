<?php

namespace Tests\Feature;

use Illuminate\Database\Eloquent\Relations\Relation;
use Tests\TestCase;

/**
 * Memastikan semua method relasi bisa dipanggil (kelas tujuan & foreign key terdefinisi).
 * Tidak butuh data, hanya membangun objek relasinya.
 */
class RelasiTest extends TestCase
{
    private function kelas(string $nama): string
    {
        foreach (glob(app_path('Models/*.php')) as $file) {
            $stem = basename($file, '.php');
            if (strtolower(str_replace('_', '', $stem)) === $nama) {
                return "App\\Models\\{$stem}";
            }
        }
        $this->fail("Model {$nama} tidak ditemukan di app/Models");
    }

    public function test_semua_relasi_terdefinisi(): void
    {
        $daftar = [
            'user' => ['pelanggan', 'promosi', 'pesananDicatat', 'pembayaranDibuat', 'pembayaranDiverifikasi', 'purchaseOrder', 'penerimaanBarang', 'pengeluaranDicatat', 'pengeluaranGaji', 'riwayatPerawatan'],
            'pelanggan' => ['user', 'sumberInfo', 'pesanan'],
            'sumberinfo' => ['pelanggan'],
            'modelpigura' => ['warna', 'detailPesanan'],
            'warnapigura' => ['modelPigura', 'detailPesanan'],
            'promosi' => ['pembuat'],
            'pesanan' => ['pelanggan', 'pencatat', 'detail', 'pembayaran'],
            'detailpesanan' => ['pesanan', 'modelPigura', 'warna', 'piguraStandar'],
            'pembayaran' => ['pesanan', 'pembuat', 'pemverifikasi', 'akunPembayaran'],
            'akunpembayaran' => ['pembayaran'],
            'pigurastandar' => ['detailPesanan', 'detailPo'],
            'bahanbaku' => ['detailPo'],
            'distributor' => ['purchaseOrder'],
            'purchaseorder' => ['distributor', 'pembuat', 'detail', 'penerimaan'],
            'detailpo' => ['purchaseOrder', 'bahanBaku', 'piguraStandar', 'detailPenerimaan'],
            'penerimaanbarang' => ['purchaseOrder', 'penerima', 'detail'],
            'detailpenerimaan' => ['penerimaan', 'detailPo'],
            'pengeluaran' => ['pencatat', 'karyawan'],
            'jadwalperawatan' => ['riwayat'],
            'riwayatperawatan' => ['jadwal', 'pengonfirmasi'],
        ];

        foreach ($daftar as $model => $methods) {
            $obj = new ($this->kelas($model))();
            foreach ($methods as $m) {
                $this->assertInstanceOf(Relation::class, $obj->{$m}(), "{$model}::{$m}() bukan relasi");
            }
        }
    }
}
