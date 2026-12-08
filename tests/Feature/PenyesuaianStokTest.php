<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PenyesuaianStokTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    private function kirim(array $o = [])
    {
        return $this->actingAs($this->buatUser('karyawan'))->post(route('stok.penyesuaian.store'), $o + [
            'alasan' => 'pemakaian_produksi',
        ]);
    }

    public function test_pemakaian_bahan_mengurangi_stok(): void
    {
        $bahan = $this->idBahan('Kaca');
        $this->setStok('bahan_baku', $bahan, 10);

        $this->kirim(['objek' => 'bahan', 'item_id' => $bahan, 'arah' => 'kurangi', 'jumlah' => 3])->assertSessionHasNoErrors();

        $this->assertSame(7, $this->stokSekarang('bahan_baku', $bahan));
    }

    public function test_hasil_produksi_pigura_standar_menambah_stok(): void
    {
        $standar = $this->idStandar('5R');
        $this->setStok('pigura_standar', $standar, 0);

        $this->kirim(['objek' => 'standar', 'item_id' => $standar, 'arah' => 'tambah', 'jumlah' => 12, 'alasan' => 'hasil_produksi'])
            ->assertSessionHasNoErrors();

        $this->assertSame(12, $this->stokSekarang('pigura_standar', $standar));
    }

    public function test_stok_tidak_boleh_minus(): void
    {
        $bahan = $this->idBahan('Kaca');
        $this->setStok('bahan_baku', $bahan, 2);

        $this->kirim(['objek' => 'bahan', 'item_id' => $bahan, 'arah' => 'kurangi', 'jumlah' => 5])->assertSessionHasErrors('jumlah');

        $this->assertSame(2, $this->stokSekarang('bahan_baku', $bahan));
    }

    public function test_koreksi_dan_rusak_wajib_catatan(): void
    {
        $bahan = $this->idBahan('Kaca');
        $this->setStok('bahan_baku', $bahan, 5);

        foreach (['koreksi_stok_opname', 'rusak_hilang', 'lainnya'] as $alasan) {
            $this->kirim(['objek' => 'bahan', 'item_id' => $bahan, 'arah' => 'kurangi', 'jumlah' => 1, 'alasan' => $alasan])
                ->assertSessionHasErrors('catatan');
        }

        $this->kirim(['objek' => 'bahan', 'item_id' => $bahan, 'arah' => 'kurangi', 'jumlah' => 1, 'alasan' => 'rusak_hilang', 'catatan' => 'Pecah saat dipotong'])
            ->assertSessionHasNoErrors();
        $this->assertSame(4, $this->stokSekarang('bahan_baku', $bahan));
    }

    public function test_item_tidak_ada_jumlah_nol_dan_alasan_ngawur_ditolak(): void
    {
        $bahan = $this->idBahan('Kaca');

        $this->kirim(['objek' => 'bahan', 'item_id' => 99999999, 'arah' => 'tambah', 'jumlah' => 1])->assertSessionHasErrors('item_id');
        $this->kirim(['objek' => 'bahan', 'item_id' => $bahan, 'arah' => 'tambah', 'jumlah' => 0])->assertSessionHasErrors('jumlah');
        $this->kirim(['objek' => 'bahan', 'item_id' => $bahan, 'arah' => 'tambah', 'jumlah' => 1, 'alasan' => 'iseng'])->assertSessionHasErrors('alasan');
    }

    public function test_pelanggan_tidak_boleh_menyesuaikan_stok(): void
    {
        $this->actingAs($this->buatUser('pelanggan'))->get(route('stok.penyesuaian.create'))->assertForbidden();
    }

    public function test_stok_menipis_memuat_item_di_bawah_batas_dari_view(): void
    {
        $bahan = DB::table('bahan_baku')->insertGetId(['nama' => 'Tipis ' . uniqid(), 'satuan' => 'boks', 'stok' => 3, 'batas_minimum' => 5]);
        $aman = DB::table('bahan_baku')->insertGetId(['nama' => 'Aman ' . uniqid(), 'satuan' => 'boks', 'stok' => 50, 'batas_minimum' => 5]);

        $menipis = $this->actingAs($this->buatUser('karyawan'))->get(route('stok.menipis'))->assertOk()->viewData('menipis');
        $bahanMenipis = $menipis->where('jenis', 'bahan_baku')->pluck('id');

        $this->assertTrue($bahanMenipis->contains($bahan));
        $this->assertFalse($bahanMenipis->contains($aman));
    }
}
