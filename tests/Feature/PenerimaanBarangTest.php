<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PenerimaanBarangTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    private function buatPoSiapTerima(string $status = 'dikirim'): array
    {
        $pemilik = $this->buatUser('pemilik');
        $dist = DB::table('distributor')->insertGetId(['nama' => 'Dist ' . uniqid()]);
        $bahan = $this->idBahan('Kaca');
        $this->setStok('bahan_baku', $bahan, 5);

        $poId = DB::table('purchase_order')->insertGetId([
            'no_po'          => 'PO-TR-' . uniqid(),
            'distributor_id' => $dist,
            'dibuat_oleh'    => $pemilik->id,
            'tanggal'        => today()->toDateString(),
            'status'         => $status,
        ]);

        $detailPoId = DB::table('detail_po')->insertGetId([
            'po_id'         => $poId,
            'bahan_baku_id' => $bahan,
            'jumlah'        => 10,
        ]);

        return [$poId, $detailPoId, $bahan];
    }

    public function test_penerimaan_bertahap_menambah_stok_otomatis_dan_po_diterima_saat_lengkap(): void
    {
        $karyawan = $this->buatUser('karyawan');
        [$poId, $detailPoId, $bahan] = $this->buatPoSiapTerima('dikirim');

        // Terima tahap 1: 4 dari 10 -> stok 5 + 4 = 9, status PO masih dikirim
        $this->actingAs($karyawan)->post(route('stok.penerimaan.store'), [
            'po_id'          => $poId,
            'tanggal_terima' => today()->toDateString(),
            'items'          => [['detail_po_id' => $detailPoId, 'jumlah_diterima' => 4]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(9, $this->stokSekarang('bahan_baku', $bahan));
        $this->assertDatabaseHas('purchase_order', ['id' => $poId, 'status' => 'dikirim']);

        // Terima melebihi sisa (7 > 6) ditolak trigger database
        $this->actingAs($karyawan)->post(route('stok.penerimaan.store'), [
            'po_id'          => $poId,
            'tanggal_terima' => today()->toDateString(),
            'items'          => [['detail_po_id' => $detailPoId, 'jumlah_diterima' => 7]],
        ])->assertSessionHasErrors('penerimaan');

        // Terima tahap 2: sisa 6 -> stok 9 + 6 = 15, status PO otomatis jadi diterima
        $this->actingAs($karyawan)->post(route('stok.penerimaan.store'), [
            'po_id'          => $poId,
            'tanggal_terima' => today()->toDateString(),
            'items'          => [['detail_po_id' => $detailPoId, 'jumlah_diterima' => 6]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(15, $this->stokSekarang('bahan_baku', $bahan));
        $this->assertDatabaseHas('purchase_order', ['id' => $poId, 'status' => 'diterima']);
    }

    public function test_pelanggan_tidak_boleh_akses_penerimaan_barang(): void
    {
        $this->actingAs($this->buatUser('pelanggan'))
            ->get(route('stok.penerimaan.index'))->assertForbidden();
    }
}
