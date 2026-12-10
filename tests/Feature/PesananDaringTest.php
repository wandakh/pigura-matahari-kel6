<?php

namespace Tests\Feature;

use App\Services\PesananService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PesananDaringTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    private function pelangganLogin(): array
    {
        $user = $this->buatUser('pelanggan');

        return [$user, $this->buatPelanggan($user)];
    }

    public function test_pengajuan_daring_menunggu_konfirmasi_dan_stok_belum_terpotong(): void
    {
        [$user, $pelangganId] = $this->pelangganLogin();
        [$modelId, $warnaId] = $this->buatModelDenganWarna();
        $standar = $this->idStandar('6R');
        DB::table('pigura_standar')->where('id', $standar)->update(['harga' => 30000]);
        $this->setStok('pigura_standar', $standar, 5);

        $this->actingAs($user)->post(route('pesanan.saya.store'), [
            'jenis' => 'standar',
            'items' => [['model_id' => $modelId, 'warna_id' => $warnaId, 'pigura_standar_id' => $standar, 'jumlah' => 2]],
        ])->assertSessionHasNoErrors();

        $pesanan = DB::table('pesanan')->where('pelanggan_id', $pelangganId)->first();
        $this->assertSame('menunggu_konfirmasi', $pesanan->status);
        $this->assertSame('daring', $pesanan->asal);
        $this->assertNull($pesanan->dicatat_oleh);
        $this->assertEquals(60000, (new PesananService())->tagihan($pesanan->id)->total_harga);
        $this->assertSame(5, $this->stokSekarang('pigura_standar', $standar));
    }

    public function test_pelanggan_tidak_bisa_memesan_atas_nama_orang_lain(): void
    {
        [$user] = $this->pelangganLogin();
        $orangLain = $this->buatPelanggan();
        [$modelId, $warnaId] = $this->buatModelDenganWarna();

        $this->actingAs($user)->post(route('pesanan.saya.store'), [
            'jenis' => 'custom', 'pelanggan_id' => $orangLain,
            'items' => [['model_id' => $modelId, 'warna_id' => $warnaId, 'jumlah' => 1, 'panjang_cm' => 10, 'lebar_cm' => 10]],
        ])->assertSessionHasErrors('pelanggan_id');

        $this->assertSame(0, DB::table('pesanan')->where('pelanggan_id', $orangLain)->count());
    }

    public function test_pelanggan_hanya_melihat_pesanan_sendiri(): void
    {
        [$user, $pelangganId] = $this->pelangganLogin();
        $milikku = $this->buatPesanan($pelangganId);
        $milikOrang = $this->buatPesanan($this->buatPelanggan());

        $res = $this->actingAs($user)->get(route('pesanan.saya.index'))->assertOk();
        $ids = $res->viewData('pesanan')->pluck('id');
        $this->assertTrue($ids->contains($milikku));
        $this->assertFalse($ids->contains($milikOrang));

        $this->actingAs($user)->get(route('pesanan.saya.show', $milikOrang))->assertNotFound();
    }

    public function test_batal_hanya_saat_menunggu_konfirmasi(): void
    {
        [$user, $pelangganId] = $this->pelangganLogin();
        $menunggu = $this->buatPesanan($pelangganId);
        $diterima = $this->buatPesanan($pelangganId, ['status' => 'diterima', 'dicatat_oleh' => $this->buatUser('karyawan')->id]);

        $this->actingAs($user)->patch(route('pesanan.saya.batal', $menunggu))->assertRedirect(route('pesanan.saya.index'));
        $this->assertDatabaseHas('pesanan', ['id' => $menunggu, 'status' => 'dibatalkan']);

        $this->actingAs($user)->patch(route('pesanan.saya.batal', $diterima))->assertSessionHasErrors('batal');
        $this->assertDatabaseHas('pesanan', ['id' => $diterima, 'status' => 'diterima']);
    }

    public function test_karyawan_tidak_boleh_memakai_halaman_pelanggan(): void
    {
        $this->actingAs($this->buatUser('karyawan'))
            ->get(route('pesanan.saya.index'))->assertForbidden();
    }

    public function test_model_nonaktif_ditolak_saat_mengajukan_pesanan(): void
    {
        [$user] = $this->pelangganLogin();
        [$modelId, $warnaId] = $this->buatModelDenganWarna();
        DB::table('model_pigura')->where('id', $modelId)->update(['aktif' => 0]);

        $this->actingAs($user)->post(route('pesanan.saya.store'), [
            'jenis' => 'custom',
            'items' => [['model_id' => $modelId, 'warna_id' => $warnaId, 'jumlah' => 1, 'panjang_cm' => 20, 'lebar_cm' => 30]],
        ])->assertSessionHasErrors('items.0.model_id');
    }

    public function test_detail_pesanan_dibatalkan_tidak_menampilkan_badge_lunas(): void
    {
        [$user, $pelangganId] = $this->pelangganLogin();
        $batal = $this->buatPesanan($pelangganId, ['asal' => 'daring', 'status' => 'dibatalkan'], 85000);

        $this->actingAs($user)
            ->get(route('pesanan.saya.show', $batal))
            ->assertOk()
            ->assertSee('Pesanan Dibatalkan')
            ->assertDontSee('Tidak Ada Sisa Tagihan');
    }
}
