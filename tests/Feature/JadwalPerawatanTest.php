<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class JadwalPerawatanTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    public function test_karyawan_tidak_boleh_kelola_jadwal(): void
    {
        $this->actingAs($this->buatUser('karyawan'))->get(route('keuangan.jadwal-perawatan.index'))->assertForbidden();
    }

    public function test_tambah_jadwal_dan_validasi_interval(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $tugas = 'Tugas ' . uniqid();

        $this->actingAs($pemilik)->post(route('keuangan.jadwal-perawatan.store'), [
            'tugas' => $tugas, 'interval_hari' => 0, 'tanggal_berikutnya' => today()->toDateString(),
        ])->assertSessionHasErrors('interval_hari');

        $this->actingAs($pemilik)->post(route('keuangan.jadwal-perawatan.store'), [
            'tugas' => $tugas, 'interval_hari' => 14, 'tanggal_berikutnya' => today()->toDateString(),
        ])->assertRedirect(route('keuangan.jadwal-perawatan.index'));

        $this->assertDatabaseHas('jadwal_perawatan', ['tugas' => $tugas, 'interval_hari' => 14, 'aktif' => 1]);
    }

    public function test_ubah_dan_nonaktifkan_tanpa_menghapus(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $id = DB::table('jadwal_perawatan')->insertGetId([
            'tugas' => 'Lama ' . uniqid(), 'interval_hari' => 7, 'tanggal_berikutnya' => today()->toDateString(), 'aktif' => 1,
        ]);

        $this->actingAs($pemilik)->put(route('keuangan.jadwal-perawatan.update', $id), [
            'tugas' => 'Baru ' . uniqid(), 'interval_hari' => 10, 'tanggal_berikutnya' => today()->addDays(10)->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('jadwal_perawatan', ['id' => $id, 'interval_hari' => 10]);

        $this->actingAs($pemilik)->patch(route('keuangan.jadwal-perawatan.aktif', $id))->assertRedirect();
        $this->assertDatabaseHas('jadwal_perawatan', ['id' => $id, 'aktif' => 0]);

        $this->actingAs($pemilik)->get(route('keuangan.jadwal-perawatan.index'))->assertOk();
        $this->actingAs($pemilik)->get(route('keuangan.jadwal-perawatan.create'))->assertOk();
        $this->actingAs($pemilik)->get(route('keuangan.jadwal-perawatan.edit', $id))->assertOk();
    }
}
