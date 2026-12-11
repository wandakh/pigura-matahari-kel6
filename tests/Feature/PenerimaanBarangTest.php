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

    public function test_penerimaan_dengan_harga_kesepakatan_otomatis_mencatat_pengeluaran_bahan_dan_mengurangi_selisih(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $karyawan = $this->buatUser('karyawan');
        $dist = DB::table('distributor')->insertGetId(['nama' => 'Dist Auto ' . uniqid()]);
        $kaca = $this->idBahan('Kaca');
        $standar = $this->idStandar('4R');
        $this->setStok('bahan_baku', $kaca, 2);
        $this->setStok('pigura_standar', $standar, 3);

        // Tanggal historis agar isolasi perhitungan laporan keuangan presisi
        $tanggalUji = '2021-07-15';
        $noPo = 'PO-AUTO-' . uniqid();
        $poId = DB::table('purchase_order')->insertGetId([
            'no_po'          => $noPo,
            'distributor_id' => $dist,
            'dibuat_oleh'    => $pemilik->id,
            'tanggal'        => $tanggalUji,
            'status'         => 'dikirim',
        ]);

        $dKaca = DB::table('detail_po')->insertGetId([
            'po_id'             => $poId,
            'bahan_baku_id'     => $kaca,
            'jumlah'            => 10,
            'harga_kesepakatan' => 50000,
        ]);
        $dStandar = DB::table('detail_po')->insertGetId([
            'po_id'             => $poId,
            'pigura_standar_id' => $standar,
            'jumlah'            => 5,
            'harga_kesepakatan' => 20000,
        ]);

        // Tahap 1: terima 4 Kaca (200.000) + 5 Pigura 4R (100.000) = 300.000
        $this->actingAs($karyawan)->post(route('stok.penerimaan.store'), [
            'po_id'          => $poId,
            'tanggal_terima' => $tanggalUji,
            'items'          => [
                ['detail_po_id' => $dKaca, 'jumlah_diterima' => 4],
                ['detail_po_id' => $dStandar, 'jumlah_diterima' => 5],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pengeluaran', [
            'dicatat_oleh' => $pemilik->id,
            'karyawan_id'  => null,
            'kategori'     => 'bahan',
            'tanggal'      => $tanggalUji,
            'nominal'      => 300000,
        ]);

        // Cek laporan keuangan langsung berkurang 300.000 pada tanggal tersebut
        $resLaporan = $this->actingAs($pemilik)
            ->get(route('keuangan.laporan', ['dari' => $tanggalUji, 'sampai' => $tanggalUji]))
            ->assertOk();
        $this->assertSame(300000.0, $resLaporan->viewData('totalPengeluaran'));
        $this->assertSame(-300000.0, $resLaporan->viewData('selisih'));

        // Tahap 2: terima sisa 6 Kaca (300.000) -> PO diterima, total pengeluaran 600.000
        $this->actingAs($karyawan)->post(route('stok.penerimaan.store'), [
            'po_id'          => $poId,
            'tanggal_terima' => $tanggalUji,
            'items'          => [
                ['detail_po_id' => $dKaca, 'jumlah_diterima' => 6],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('purchase_order', ['id' => $poId, 'status' => 'diterima']);
        $totalPengeluaranPo = (float) DB::table('pengeluaran')
            ->where('kategori', 'bahan')
            ->where('tanggal', $tanggalUji)
            ->where('keterangan', 'like', "%{$noPo}%")
            ->sum('nominal');
        $this->assertSame(600000.0, $totalPengeluaranPo);
    }

    public function test_penerimaan_tanpa_harga_kesepakatan_tidak_membuat_pengeluaran(): void
    {
        $karyawan = $this->buatUser('karyawan');
        [$poId, $detailPoId] = $this->buatPoSiapTerima('dikirim');
        $noPo = DB::table('purchase_order')->where('id', $poId)->value('no_po');

        $this->actingAs($karyawan)->post(route('stok.penerimaan.store'), [
            'po_id'          => $poId,
            'tanggal_terima' => today()->toDateString(),
            'items'          => [['detail_po_id' => $detailPoId, 'jumlah_diterima' => 5]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, DB::table('pengeluaran')->where('keterangan', 'like', "%{$noPo}%")->count());
    }
}
