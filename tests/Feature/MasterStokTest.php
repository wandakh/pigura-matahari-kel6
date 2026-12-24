<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class MasterStokTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    public function test_pelanggan_tidak_boleh_masuk_halaman_stok(): void
    {
        $this->actingAs($this->buatUser('pelanggan'))->get(route('stok.bahan-baku.index'))->assertForbidden();
    }

    public function test_ubah_harga_dan_batas_minimum_pigura_standar_tanpa_menyentuh_stok(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $id = $this->idStandar('4R');
        $this->setStok('pigura_standar', $id, 7, $karyawan->id);

        $this->actingAs($karyawan)->put(route('stok.pigura-standar.update', $id), [
            'harga' => 15000, 'batas_minimum' => 3, 'stok' => 999,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pigura_standar', ['id' => $id, 'batas_minimum' => 3]);
        $this->assertEquals(15000, DB::table('pigura_standar')->where('id', $id)->value('harga'));
        $this->assertSame(7, $this->stokSekarang('pigura_standar', $id)); // stok 999 diabaikan
    }

    public function test_tambah_bahan_baku_stok_awal_nol_dan_input_stok_diabaikan(): void
    {
        $nama = 'Bahan ' . uniqid();

        $this->actingAs($this->buatUser('karyawan'))->post(route('stok.bahan-baku.store'), [
            'nama' => $nama, 'satuan' => 'lembar', 'batas_minimum' => 2, 'stok' => 50,
        ])->assertRedirect(route('stok.bahan-baku.index'));

        $this->assertSame(0, (int) DB::table('bahan_baku')->where('nama', $nama)->value('stok'));
    }

    public function test_nama_bahan_baku_tidak_boleh_kembar_dan_batas_tidak_negatif(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $nama = 'Bahan ' . uniqid();
        DB::table('bahan_baku')->insert(['nama' => $nama, 'satuan' => 'boks', 'stok' => 0, 'batas_minimum' => 0]);

        $this->actingAs($karyawan)->post(route('stok.bahan-baku.store'), ['nama' => $nama, 'satuan' => 'boks', 'batas_minimum' => 1])
            ->assertSessionHasErrors('nama');
        $this->actingAs($karyawan)->post(route('stok.bahan-baku.store'), ['nama' => 'Lain ' . uniqid(), 'satuan' => 'boks', 'batas_minimum' => -1])
            ->assertSessionHasErrors('batas_minimum');
    }

    public function test_ubah_bahan_baku_boleh_memakai_nama_sendiri(): void
    {
        $id = DB::table('bahan_baku')->insertGetId(['nama' => 'Bahan ' . uniqid(), 'satuan' => 'boks', 'stok' => 0, 'batas_minimum' => 0]);
        $nama = DB::table('bahan_baku')->where('id', $id)->value('nama');

        $this->actingAs($this->buatUser('karyawan'))->put(route('stok.bahan-baku.update', $id), [
            'nama' => $nama, 'satuan' => 'lembar', 'batas_minimum' => 5,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bahan_baku', ['id' => $id, 'satuan' => 'lembar', 'batas_minimum' => 5]);
    }

    public function test_distributor_crud_dan_hapus_yang_dipakai_po_ditolak(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $pemilik = $this->buatUser('pemilik');
        $nama = 'Distributor ' . uniqid();

        $this->actingAs($karyawan)->post(route('stok.distributor.store'), ['nama' => $nama, 'kontak' => '0812'])->assertRedirect();
        $dipakai = DB::table('distributor')->where('nama', $nama)->value('id');

        DB::table('purchase_order')->insert([
            'no_po' => 'PO-T-' . uniqid(), 'distributor_id' => $dipakai, 'dibuat_oleh' => $pemilik->id, 'tanggal' => today()->toDateString(),
        ]);

        $this->actingAs($karyawan)->delete(route('stok.distributor.destroy', $dipakai))->assertSessionHasErrors('hapus');
        $this->assertDatabaseHas('distributor', ['id' => $dipakai]);

        $bebas = DB::table('distributor')->insertGetId(['nama' => 'Bebas ' . uniqid()]);
        $this->actingAs($karyawan)->delete(route('stok.distributor.destroy', $bebas))->assertRedirect();
        $this->assertDatabaseMissing('distributor', ['id' => $bebas]);
    }
}
