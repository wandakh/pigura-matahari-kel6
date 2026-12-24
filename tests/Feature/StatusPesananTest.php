<?php

namespace Tests\Feature;

use App\Services\PesananService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class StatusPesananTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    private function pesananStatus(string $status, array $o = [], ?float $total = 100000): array
    {
        $karyawan = $this->buatUser('karyawan');
        $id = $this->buatPesanan($this->buatPelanggan(), array_merge([
            'status' => $status, 'dicatat_oleh' => $karyawan->id,
        ], $o), $total);

        return [$karyawan, $id];
    }

    public function test_transisi_valid_custom(): void
    {
        [$karyawan, $id] = $this->pesananStatus('diterima');

        foreach (['menunggu_bahan', 'dikerjakan', 'selesai'] as $berikut) {
            $this->actingAs($karyawan)->patch(route('pesanan.status', $id), ['status' => $berikut])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('pesanan', ['id' => $id, 'status' => $berikut]);
        }
    }

    public function test_loncat_status_ditolak(): void
    {
        [$karyawan, $id] = $this->pesananStatus('diterima');

        $this->actingAs($karyawan)->patch(route('pesanan.status', $id), ['status' => 'diambil_diantar'])
            ->assertSessionHasErrors('status');
        $this->assertDatabaseHas('pesanan', ['id' => $id, 'status' => 'diterima']);
    }

    public function test_custom_tidak_boleh_langsung_selesai_tetapi_standar_boleh(): void
    {
        [$karyawan, $custom] = $this->pesananStatus('diterima', ['jenis' => 'custom']);
        [, $standar] = $this->pesananStatus('diterima', ['jenis' => 'standar']);

        $this->actingAs($karyawan)->patch(route('pesanan.status', $custom), ['status' => 'selesai'])->assertSessionHasErrors('status');
        $this->actingAs($karyawan)->patch(route('pesanan.status', $standar), ['status' => 'selesai'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pesanan', ['id' => $standar, 'status' => 'selesai']);
    }

    public function test_pesanan_standar_menunggu_bahan_tidak_boleh_dilompati(): void
    {
        // stok kurang: harus diterima ulang lewat prosedur, bukan dipindah manual (stok bisa tidak terpotong)
        [$karyawan, $id] = $this->pesananStatus('menunggu_bahan', ['jenis' => 'standar']);

        $this->actingAs($karyawan)->patch(route('pesanan.status', $id), ['status' => 'dikerjakan'])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('pesanan', ['id' => $id, 'status' => 'menunggu_bahan']);
    }

    public function test_penyerahan_butuh_lunas_bila_aturan_aktif(): void
    {
        if (! PesananService::WAJIB_LUNAS_SEBELUM_PENYERAHAN) {
            $this->markTestSkipped('Aturan wajib lunas dimatikan di PesananService.');
        }
        [$karyawan, $id] = $this->pesananStatus('selesai', [], 100000);

        $this->actingAs($karyawan)->patch(route('pesanan.serahkan', $id), ['metode_penyerahan' => 'diambil'])
            ->assertSessionHasErrors('status');
        $this->assertDatabaseHas('pesanan', ['id' => $id, 'status' => 'selesai']);

        $this->buatPembayaran($id, $karyawan->id, 100000, ['jenis' => 'pelunasan']);

        $this->actingAs($karyawan)->patch(route('pesanan.serahkan', $id), ['metode_penyerahan' => 'diambil'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pesanan', ['id' => $id, 'status' => 'diambil_diantar', 'metode_penyerahan' => 'diambil']);
        $this->assertNotNull(DB::table('pesanan')->where('id', $id)->value('tgl_penyerahan'));
    }

    public function test_serahkan_hanya_untuk_status_selesai(): void
    {
        [$karyawan, $id] = $this->pesananStatus('dikerjakan');

        $this->actingAs($karyawan)->patch(route('pesanan.serahkan', $id), ['metode_penyerahan' => 'diantar'])
            ->assertSessionHasErrors('status');
    }

    public function test_pesanan_yang_sudah_dikerjakan_tidak_bisa_dibatalkan(): void
    {
        [$karyawan, $id] = $this->pesananStatus('dikerjakan');

        $this->actingAs($karyawan)->patch(route('pesanan.batalkan', $id))->assertSessionHasErrors('status');
        $this->assertDatabaseHas('pesanan', ['id' => $id, 'status' => 'dikerjakan']);
    }

    // --- memanggil sp_terima_pesanan / sp_batalkan_pesanan: hanya di database *_test ---

    public function test_pembatalan_pesanan_diterima_mengembalikan_stok_pigura_standar(): void
    {
        $this->butuhDatabaseTes();
        $karyawan = $this->buatUser('karyawan');
        $standar = $this->idStandar('6R');
        $this->setStok('pigura_standar', $standar, 10);

        [$modelId, $warnaId] = $this->buatModelDenganWarna();
        $id = $this->buatPesanan($this->buatPelanggan(), ['jenis' => 'standar', 'asal' => 'daring'], null);
        DB::table('detail_pesanan')->insert([
            'pesanan_id' => $id, 'model_id' => $modelId, 'warna_id' => $warnaId,
            'pigura_standar_id' => $standar, 'jumlah' => 4, 'harga_satuan' => 10000,
        ]);

        $this->actingAs($karyawan)->post(route('pesanan.antrean.konfirmasi', $id))->assertSessionHasNoErrors();
        $this->assertSame(6, $this->stokSekarang('pigura_standar', $standar));

        $this->actingAs($karyawan)->patch(route('pesanan.batalkan', $id))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pesanan', ['id' => $id, 'status' => 'dibatalkan']);
        $this->assertSame(10, $this->stokSekarang('pigura_standar', $standar)); // dikembalikan prosedur
    }

    public function test_daftar_pesanan_menyediakan_ubah_status_langsung_dan_kembali_ke_daftar(): void
    {
        [$karyawan, $id] = $this->pesananStatus('diterima', ['jenis' => 'standar']);
        $noNota = DB::table('pesanan')->where('id', $id)->value('no_nota');

        $this->actingAs($karyawan)
            ->get(route('pesanan.pesanan.index'))
            ->assertOk()
            ->assertSee('aria-label="Ubah status ' . $noNota . '"', false);

        $this->actingAs($karyawan)
            ->from(route('pesanan.pesanan.index'))
            ->patch(route('pesanan.status', $id), ['status' => 'dikerjakan', 'kembali' => '1'])
            ->assertRedirect(route('pesanan.pesanan.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('pesanan', ['id' => $id, 'status' => 'dikerjakan']);
    }
}
