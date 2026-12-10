<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class KonfirmasiTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    /** Pengajuan daring standar: pesanan menunggu_konfirmasi + 1 detail. */
    private function ajuanStandar(int $standarId, int $jumlah): int
    {
        [$modelId, $warnaId] = $this->buatModelDenganWarna();
        $pesananId = $this->buatPesanan($this->buatPelanggan(), ['jenis' => 'standar', 'asal' => 'daring'], null);
        DB::table('detail_pesanan')->insert([
            'pesanan_id' => $pesananId, 'model_id' => $modelId, 'warna_id' => $warnaId,
            'pigura_standar_id' => $standarId, 'jumlah' => $jumlah, 'harga_satuan' => 10000,
        ]);

        return $pesananId;
    }

    // --- memanggil sp_terima_pesanan: hanya di database *_test ---

    public function test_konfirmasi_memotong_stok_sekali_dan_mengisi_pencatat(): void
    {
        $this->butuhDatabaseTes();
        $karyawan = $this->buatUser('karyawan');
        $standar = $this->idStandar('8R');
        $this->setStok('pigura_standar', $standar, 10);
        $pesananId = $this->ajuanStandar($standar, 4);

        $this->actingAs($karyawan)->post(route('pesanan.antrean.konfirmasi', $pesananId))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pesanan', ['id' => $pesananId, 'status' => 'diterima', 'dicatat_oleh' => $karyawan->id]);
        $this->assertSame(6, $this->stokSekarang('pigura_standar', $standar));

        // konfirmasi kedua ditolak dan stok tidak terpotong lagi
        $this->actingAs($karyawan)->post(route('pesanan.antrean.konfirmasi', $pesananId))->assertSessionHasErrors('konfirmasi');
        $this->assertSame(6, $this->stokSekarang('pigura_standar', $standar));
    }

    public function test_stok_kurang_jadi_menunggu_bahan_lalu_bisa_diterima_ulang(): void
    {
        $this->butuhDatabaseTes();
        $karyawan = $this->buatUser('karyawan');
        $standar = $this->idStandar('12R');
        $this->setStok('pigura_standar', $standar, 1);
        $pesananId = $this->ajuanStandar($standar, 5);

        $this->actingAs($karyawan)->post(route('pesanan.antrean.konfirmasi', $pesananId))->assertSessionHas('peringatan');
        $this->assertDatabaseHas('pesanan', ['id' => $pesananId, 'status' => 'menunggu_bahan', 'dicatat_oleh' => $karyawan->id]);
        $this->assertSame(1, $this->stokSekarang('pigura_standar', $standar));

        // stok masuk, lalu diterima ulang
        $this->setStok('pigura_standar', $standar, 10);
        $this->actingAs($karyawan)->post(route('pesanan.antrean.konfirmasi', $pesananId))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pesanan', ['id' => $pesananId, 'status' => 'diterima']);
        $this->assertSame(5, $this->stokSekarang('pigura_standar', $standar));
    }

    // --- tanpa prosedur ---

    public function test_pesanan_custom_menunggu_bahan_tidak_bisa_diterima_ulang(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $id = $this->buatPesanan($this->buatPelanggan(), ['status' => 'menunggu_bahan', 'dicatat_oleh' => $karyawan->id, 'jenis' => 'custom']);

        $this->actingAs($karyawan)->post(route('pesanan.antrean.konfirmasi', $id))->assertSessionHasErrors('konfirmasi');
        $this->assertDatabaseHas('pesanan', ['id' => $id, 'status' => 'menunggu_bahan']);
    }

    public function test_halaman_detail_menandai_item_yang_stoknya_kurang(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $standar = $this->idStandar('4R');
        $this->setStok('pigura_standar', $standar, 1);
        $pesananId = $this->ajuanStandar($standar, 3);

        $res = $this->actingAs($karyawan)->get(route('pesanan.antrean.show', $pesananId))
            ->assertOk()
            ->assertDontSee('Konfirmasi &amp; Terima Pesanan', false)
            ->assertSee('Tolak Pengajuan');

        $this->assertCount(1, $res->viewData('stokKurang'));

        $this->actingAs($karyawan)->get(route('pesanan.pesanan.show', $pesananId))
            ->assertOk()
            ->assertDontSee('Konfirmasi &amp; Terima Pesanan', false)
            ->assertSee('Tolak Pengajuan');
    }

    public function test_tolak_pengajuan_hanya_saat_menunggu_konfirmasi(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $menunggu = $this->buatPesanan($this->buatPelanggan(), ['asal' => 'daring']);
        $diterima = $this->buatPesanan($this->buatPelanggan(), ['status' => 'diterima', 'dicatat_oleh' => $karyawan->id]);

        $this->actingAs($karyawan)->post(route('pesanan.antrean.tolak', $menunggu))->assertRedirect(route('pesanan.antrean.index'));
        $this->assertDatabaseHas('pesanan', ['id' => $menunggu, 'status' => 'dibatalkan']);

        $this->actingAs($karyawan)->post(route('pesanan.antrean.tolak', $diterima))->assertSessionHasErrors('konfirmasi');
        $this->assertDatabaseHas('pesanan', ['id' => $diterima, 'status' => 'diterima']);
    }

    public function test_antrean_hanya_berisi_status_yang_dipilih(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $pelanggan = $this->buatPelanggan();
        $menunggu = $this->buatPesanan($pelanggan);
        $bahan = $this->buatPesanan($pelanggan, ['status' => 'menunggu_bahan', 'dicatat_oleh' => $karyawan->id]);

        $halMenunggu = $this->actingAs($karyawan)->get(route('pesanan.antrean.index'))->viewData('pesanan');
        $terakhirMenunggu = $halMenunggu->lastPage() > 1
            ? $this->actingAs($karyawan)->get(route('pesanan.antrean.index', ['page' => $halMenunggu->lastPage()]))->viewData('pesanan')
            : $halMenunggu;

        $this->assertTrue($terakhirMenunggu->pluck('id')->contains($menunggu));
        $this->assertFalse($halMenunggu->pluck('id')->contains($bahan));
        $this->assertFalse($terakhirMenunggu->pluck('id')->contains($bahan));
        $this->assertTrue($terakhirMenunggu->every(fn ($p) => $p->status === 'menunggu_konfirmasi'));

        $halBahan = $this->actingAs($karyawan)->get(route('pesanan.antrean.index', ['status' => 'menunggu_bahan']))->viewData('pesanan');
        $terakhirBahan = $halBahan->lastPage() > 1
            ? $this->actingAs($karyawan)->get(route('pesanan.antrean.index', ['status' => 'menunggu_bahan', 'page' => $halBahan->lastPage()]))->viewData('pesanan')
            : $halBahan;

        $this->assertTrue($terakhirBahan->pluck('id')->contains($bahan));
        $this->assertFalse($terakhirBahan->pluck('id')->contains($menunggu));
        $this->assertTrue($terakhirBahan->every(fn ($p) => $p->status === 'menunggu_bahan'));
    }

    public function test_pelanggan_tidak_boleh_masuk_antrean(): void
    {
        $this->actingAs($this->buatUser('pelanggan'))
            ->get(route('pesanan.antrean.index'))->assertForbidden();
    }
}
