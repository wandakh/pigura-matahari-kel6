<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PenerimaanTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    /** PO berstatus dikirim dengan satu item bahan (jumlah dipesan 10). @return array{0:int,1:int,2:int,3:int} [pemilik, po, detail_po, bahan] */
    private function poDikirim(int $dipesan = 10): array
    {
        $pemilik = $this->buatUser('pemilik');
        $bahan = DB::table('bahan_baku')->insertGetId(['nama' => 'Bahan ' . uniqid(), 'satuan' => 'lembar', 'stok' => 0, 'batas_minimum' => 0]);
        $po = DB::table('purchase_order')->insertGetId([
            'no_po' => 'PO-T-' . uniqid(), 'distributor_id' => DB::table('distributor')->insertGetId(['nama' => 'D ' . uniqid()]),
            'dibuat_oleh' => $pemilik->id, 'tanggal' => today()->toDateString(), 'status' => 'dikirim',
        ]);
        $detail = DB::table('detail_po')->insertGetId(['po_id' => $po, 'bahan_baku_id' => $bahan, 'jumlah' => $dipesan]);

        return [$pemilik->id, $po, $detail, $bahan];
    }

    public function test_penerimaan_sebagian_menaikkan_stok_dan_po_tetap_dikirim(): void
    {
        [, $po, $detail, $bahan] = $this->poDikirim(10);

        $this->actingAs($this->buatUser('karyawan'))->post(route('stok.penerimaan.store', $po), [
            'tanggal_terima' => today()->toDateString(), 'jumlah' => [$detail => 4],
        ])->assertSessionHasNoErrors();

        $this->assertSame(4, $this->stokSekarang('bahan_baku', $bahan)); // dinaikkan trigger
        $this->assertDatabaseHas('purchase_order', ['id' => $po, 'status' => 'dikirim']);
    }

    public function test_item_pigura_standar_menaikkan_stok_pigura_standar(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $standar = $this->idStandar('8R');
        $this->setStok('pigura_standar', $standar, 2);
        $po = DB::table('purchase_order')->insertGetId([
            'no_po' => 'PO-T-' . uniqid(), 'distributor_id' => DB::table('distributor')->insertGetId(['nama' => 'D ' . uniqid()]),
            'dibuat_oleh' => $pemilik->id, 'tanggal' => today()->toDateString(), 'status' => 'dikirim',
        ]);
        $detail = DB::table('detail_po')->insertGetId(['po_id' => $po, 'pigura_standar_id' => $standar, 'jumlah' => 10]);

        $this->actingAs($this->buatUser('karyawan'))->post(route('stok.penerimaan.store', $po), [
            'tanggal_terima' => today()->toDateString(), 'jumlah' => [$detail => 10],
        ])->assertSessionHasNoErrors();

        $this->assertSame(12, $this->stokSekarang('pigura_standar', $standar));
        $this->assertDatabaseHas('purchase_order', ['id' => $po, 'status' => 'diterima']);
    }

    public function test_penerimaan_lengkap_menutup_po_lewat_controller(): void
    {
        [, $po, $detail, $bahan] = $this->poDikirim(10);
        $karyawan = $this->buatUser('karyawan');

        foreach ([6, 4] as $jumlah) {
            $this->actingAs($karyawan)->post(route('stok.penerimaan.store', $po), [
                'tanggal_terima' => today()->toDateString(), 'jumlah' => [$detail => $jumlah],
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame(10, $this->stokSekarang('bahan_baku', $bahan));
        $this->assertDatabaseHas('purchase_order', ['id' => $po, 'status' => 'diterima']);
    }

    public function test_melebihi_sisa_ditolak_dan_stok_tidak_berubah(): void
    {
        [, $po, $detail, $bahan] = $this->poDikirim(10);

        $this->actingAs($this->buatUser('karyawan'))->post(route('stok.penerimaan.store', $po), [
            'tanggal_terima' => today()->toDateString(), 'jumlah' => [$detail => 11],
        ])->assertSessionHasErrors("jumlah.$detail");

        $this->assertSame(0, $this->stokSekarang('bahan_baku', $bahan));
        $this->assertSame(0, DB::table('penerimaan_barang')->where('po_id', $po)->count());
    }

    public function test_semua_jumlah_nol_ditolak(): void
    {
        [, $po, $detail] = $this->poDikirim(10);

        $this->actingAs($this->buatUser('karyawan'))->post(route('stok.penerimaan.store', $po), [
            'tanggal_terima' => today()->toDateString(), 'jumlah' => [$detail => 0],
        ])->assertSessionHasErrors('jumlah');
    }

    public function test_po_bukan_dikirim_tidak_bisa_diterima(): void
    {
        [, $po, $detail] = $this->poDikirim(10);
        DB::table('purchase_order')->where('id', $po)->update(['status' => 'terkirim']);

        $this->actingAs($this->buatUser('karyawan'))->post(route('stok.penerimaan.store', $po), [
            'tanggal_terima' => today()->toDateString(), 'jumlah' => [$detail => 1],
        ])->assertSessionHasErrors('status');
    }

    public function test_detail_po_milik_po_lain_ditolak(): void
    {
        [, $poA, $detailA] = $this->poDikirim(10);
        [, $poB] = $this->poDikirim(10);

        $this->actingAs($this->buatUser('karyawan'))->post(route('stok.penerimaan.store', $poB), [
            'tanggal_terima' => today()->toDateString(), 'jumlah' => [$detailA => 1],
        ])->assertSessionHasErrors('jumlah');
    }

    public function test_daftar_siap_terima_hanya_po_dikirim(): void
    {
        [, $dikirim] = $this->poDikirim(5);
        [, $lain] = $this->poDikirim(5);
        DB::table('purchase_order')->where('id', $lain)->update(['status' => 'draft']);

        $ids = $this->actingAs($this->buatUser('karyawan'))->get(route('stok.penerimaan.index'))->viewData('daftar')->pluck('id');

        $this->assertTrue($ids->contains($dikirim));
        $this->assertFalse($ids->contains($lain));
    }
}
