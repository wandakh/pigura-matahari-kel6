<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PengeluaranTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    private function payload(array $o = []): array
    {
        return array_merge([
            'kategori' => 'operasional', 'tanggal' => today()->toDateString(), 'nominal' => 150000, 'keterangan' => 'Listrik',
        ], $o);
    }

    public function test_hanya_pemilik_boleh_mengakses(): void
    {
        $this->actingAs($this->buatUser('karyawan'))->get(route('keuangan.pengeluaran.index'))->assertForbidden();
        $this->actingAs($this->buatUser('pelanggan'))->get(route('keuangan.pengeluaran.index'))->assertForbidden();
    }

    public function test_catat_pengeluaran_non_gaji_mengisi_pencatat_dan_mengosongkan_karyawan(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $karyawan = $this->buatUser('karyawan');

        $this->actingAs($pemilik)->post(route('keuangan.pengeluaran.store'), $this->payload(['karyawan_id' => $karyawan->id]))
            ->assertSessionHasNoErrors();

        $row = DB::table('pengeluaran')->where('dicatat_oleh', $pemilik->id)->first();
        $this->assertNotNull($row);
        $this->assertNull($row->karyawan_id); // bukan gaji, jadi karyawan_id diabaikan
    }

    public function test_gaji_wajib_karyawan_dan_harus_berperan_karyawan(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $karyawan = $this->buatUser('karyawan');
        $pelanggan = $this->buatUser('pelanggan');

        $this->actingAs($pemilik)->post(route('keuangan.pengeluaran.store'), $this->payload(['kategori' => 'gaji']))
            ->assertSessionHasErrors('karyawan_id');
        $this->actingAs($pemilik)->post(route('keuangan.pengeluaran.store'), $this->payload(['kategori' => 'gaji', 'karyawan_id' => $pelanggan->id]))
            ->assertSessionHasErrors('karyawan_id');

        $this->actingAs($pemilik)->post(route('keuangan.pengeluaran.store'), $this->payload(['kategori' => 'gaji', 'karyawan_id' => $karyawan->id]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pengeluaran', ['kategori' => 'gaji', 'karyawan_id' => $karyawan->id]);
    }

    public function test_nominal_nol_atau_kategori_ngawur_ditolak(): void
    {
        $pemilik = $this->buatUser('pemilik');

        $this->actingAs($pemilik)->post(route('keuangan.pengeluaran.store'), $this->payload(['nominal' => 0]))->assertSessionHasErrors('nominal');
        $this->actingAs($pemilik)->post(route('keuangan.pengeluaran.store'), $this->payload(['kategori' => 'hiburan']))->assertSessionHasErrors('kategori');
    }

    public function test_ubah_dan_hapus(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $id = DB::table('pengeluaran')->insertGetId([
            'dicatat_oleh' => $pemilik->id, 'kategori' => 'perawatan', 'tanggal' => today()->toDateString(), 'nominal' => 500000,
        ]);

        $this->actingAs($pemilik)->put(route('keuangan.pengeluaran.update', $id), $this->payload(['kategori' => 'perawatan', 'nominal' => 600000]))
            ->assertSessionHasNoErrors();
        $this->assertEquals(600000, DB::table('pengeluaran')->where('id', $id)->value('nominal'));

        $this->actingAs($pemilik)->delete(route('keuangan.pengeluaran.destroy', $id))->assertRedirect();
        $this->assertDatabaseMissing('pengeluaran', ['id' => $id]);
    }

    public function test_filter_bulan_dan_kategori_menjumlahkan_dengan_benar(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $dasar = ['dicatat_oleh' => $pemilik->id];
        DB::table('pengeluaran')->insert($dasar + ['kategori' => 'bahan', 'tanggal' => '2020-03-05', 'nominal' => 100000]);
        DB::table('pengeluaran')->insert($dasar + ['kategori' => 'bahan', 'tanggal' => '2020-03-20', 'nominal' => 50000]);
        DB::table('pengeluaran')->insert($dasar + ['kategori' => 'perawatan', 'tanggal' => '2020-03-10', 'nominal' => 700000]);
        DB::table('pengeluaran')->insert($dasar + ['kategori' => 'bahan', 'tanggal' => '2020-04-01', 'nominal' => 999999]);

        $res = $this->actingAs($pemilik)->get(route('keuangan.pengeluaran.index', ['bulan' => '2020-03', 'kategori' => 'bahan']))->assertOk();

        $this->assertSame(150000.0, $res->viewData('total'));
        $this->assertCount(2, $res->viewData('pengeluaran')->items());

        $this->actingAs($pemilik)->get(route('keuangan.pengeluaran.create'))->assertOk();
        $idEdit = $res->viewData('pengeluaran')->items()[0]->id;
        $this->actingAs($pemilik)->get(route('keuangan.pengeluaran.edit', $idEdit))->assertOk();
    }
}
