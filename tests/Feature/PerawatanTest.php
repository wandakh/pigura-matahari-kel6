<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PerawatanTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    private function jadwal(array $o = []): int
    {
        return DB::table('jadwal_perawatan')->insertGetId(array_merge([
            'tugas' => 'Tugas ' . substr(uniqid(), -8), 'interval_hari' => 30,
            'tanggal_berikutnya' => today()->subDays(2)->toDateString(), 'aktif' => 1,
        ], $o));
    }

    public function test_konfirmasi_menggeser_tanggal_berikutnya_lewat_prosedur(): void
    {
        $this->butuhDatabaseTes(); // sp_konfirmasi_perawatan meng-commit transaksi, jadi hanya di database *_test
        $karyawan = $this->buatUser('karyawan');
        $id = $this->jadwal(['interval_hari' => 30]);
        $tanggal = today()->subDay()->toDateString();

        $this->actingAs($karyawan)->post(route('keuangan.perawatan.store', $id), [
            'tanggal_dilaksanakan' => $tanggal, 'catatan' => 'Sudah diganti',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('riwayat_perawatan', ['jadwal_id' => $id, 'dikonfirmasi_oleh' => $karyawan->id]);
        $this->assertSame(
            today()->subDay()->addDays(30)->toDateString(),
            (string) DB::table('jadwal_perawatan')->where('id', $id)->value('tanggal_berikutnya')
        );
    }

    public function test_tanggal_masa_depan_ditolak(): void
    {
        $id = $this->jadwal();

        $this->actingAs($this->buatUser('karyawan'))->post(route('keuangan.perawatan.store', $id), [
            'tanggal_dilaksanakan' => today()->addDay()->toDateString(),
        ])->assertSessionHasErrors('tanggal_dilaksanakan');
    }

    public function test_jadwal_nonaktif_tidak_bisa_dikonfirmasi(): void
    {
        $id = $this->jadwal(['aktif' => 0]);

        $this->actingAs($this->buatUser('karyawan'))->post(route('keuangan.perawatan.store', $id), [
            'tanggal_dilaksanakan' => today()->toDateString(),
        ])->assertNotFound();
    }

    public function test_daftar_hanya_yang_aktif_dan_jatuh_tempo(): void
    {
        $jatuhTempo = $this->jadwal();
        $belum = $this->jadwal(['tanggal_berikutnya' => today()->addDays(5)->toDateString()]);
        $nonaktif = $this->jadwal(['aktif' => 0]);

        $ids = $this->actingAs($this->buatUser('karyawan'))->get(route('keuangan.perawatan.index'))->viewData('jatuhTempo')->pluck('id');

        $this->assertTrue($ids->contains($jatuhTempo));
        $this->assertFalse($ids->contains($belum));
        $this->assertFalse($ids->contains($nonaktif));
    }

    public function test_riwayat_per_jadwal_dan_pelanggan_ditolak(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $id = $this->jadwal();
        DB::table('riwayat_perawatan')->insert([
            'jadwal_id' => $id, 'dikonfirmasi_oleh' => $karyawan->id, 'tanggal_dilaksanakan' => today()->toDateString(),
        ]);

        $res = $this->actingAs($karyawan)->get(route('keuangan.perawatan.riwayat', $id))->assertOk();
        $this->assertCount(1, $res->viewData('riwayat')->items());
        $this->actingAs($karyawan)->get(route('keuangan.perawatan.create', $id))->assertOk();

        $this->actingAs($this->buatUser('pelanggan'))->get(route('keuangan.perawatan.riwayat', $id))->assertForbidden();
    }
}
