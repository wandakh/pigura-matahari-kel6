<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PenyesuaianDanStokMenipisTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    public function test_karyawan_bisa_sesuaikan_stok_dan_stok_negatif_ditolak(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $bahan = $this->idBahan('Kaca');
        $this->setStok('bahan_baku', $bahan, 5);

        $this->actingAs($karyawan)->post(route('stok.penyesuaian.store'), [
            'jenis'   => 'bahan_baku',
            'item_id' => $bahan,
            'aksi'    => 'tambah',
            'jumlah'  => 4,
        ])->assertRedirect(route('stok.penyesuaian.create'));

        $this->assertSame(9, $this->stokSekarang('bahan_baku', $bahan));

        // Kurang melebihi stok ditolak
        $this->actingAs($karyawan)->post(route('stok.penyesuaian.store'), [
            'jenis'   => 'bahan_baku',
            'item_id' => $bahan,
            'aksi'    => 'kurang',
            'jumlah'  => 20,
        ])->assertSessionHasErrors('jumlah');

        $this->assertSame(9, $this->stokSekarang('bahan_baku', $bahan));
    }

    public function test_stok_menipis_menampilkan_item_dibawah_batas_minimum(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $bahan = $this->idBahan('Batangan fiber');
        DB::table('bahan_baku')->where('id', $bahan)->update(['stok' => 1, 'batas_minimum' => 3]);

        $res = $this->actingAs($karyawan)->get(route('stok.menipis'))->assertOk();
        $this->assertTrue($res->viewData('daftar')->contains('barang', 'Batangan fiber'));
    }

    public function test_riwayat_harga_beli_khusus_pemilik(): void
    {
        $this->actingAs($this->buatUser('karyawan'))->get(route('stok.riwayat-harga'))->assertForbidden();
        $this->actingAs($this->buatUser('pemilik'))->get(route('stok.riwayat-harga'))->assertOk();
    }
}
