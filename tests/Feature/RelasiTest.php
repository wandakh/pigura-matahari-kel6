<?php

namespace Tests\Feature;

use Illuminate\Database\Eloquent\Relations\Relation;
use Tests\TestCase;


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
            'user' => ['pelanggan', 'promosi', 'pesananDicatat', 'pembayaranDicatat', 'purchaseOrder', 'penerimaanBarang', 'pengeluaranDicatat', 'pengeluaranGaji', 'mutasiStok', 'riwayatPerawatan'],
            'pelanggan' => ['user', 'sumberInfo', 'pesanan'],
            'sumberinfo' => ['pelanggan'],
            'modelpigura' => ['warna', 'detailPesanan'],
            'warnapigura' => ['modelPigura', 'detailPesanan'],
            'promosi' => ['pembuat'],
            'pesanan' => ['pelanggan', 'pencatat', 'detail', 'pembayaran'],
            'detailpesanan' => ['pesanan', 'modelPigura', 'warna', 'piguraStandar', 'mutasiStok'],
            'pembayaran' => ['pesanan', 'pencatat'],
            'pigurastandar' => ['detailPesanan', 'mutasiStok'],
            'bahanbaku' => ['detailPo', 'mutasiStok'],
            'distributor' => ['purchaseOrder'],
            'purchaseorder' => ['distributor', 'pembuat', 'detail', 'penerimaan'],
            'detailpo' => ['purchaseOrder', 'bahanBaku', 'detailPenerimaan'],
            'penerimaanbarang' => ['purchaseOrder', 'penerima', 'detail'],
            'detailpenerimaan' => ['penerimaan', 'detailPo', 'mutasiStok'],
            'mutasistok' => ['bahanBaku', 'piguraStandar', 'detailPenerimaan', 'detailPesanan', 'pencatat'],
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
