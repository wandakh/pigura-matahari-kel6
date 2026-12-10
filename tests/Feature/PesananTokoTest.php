<?php

namespace Tests\Feature;

use App\Services\PesananService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PesananTokoTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    private function payloadStandar(int $pelangganId, int $standarId, int $modelId, int $warnaId, int $jumlah = 3): array
    {
        return [
            'jenis' => 'standar',
            'pelanggan_id' => $pelangganId,
            'items' => [[
                'model_id' => $modelId, 'warna_id' => $warnaId,
                'pigura_standar_id' => $standarId, 'jumlah' => $jumlah,
            ]],
        ];
    }

    // --- Tes yang memanggil sp_terima_pesanan (meng-commit data): hanya di database *_test ---

    public function test_pesanan_standar_stok_cukup_diterima_stok_turun_dan_total_dihitung(): void
    {
        $this->butuhDatabaseTes();
        $karyawan = $this->buatUser('karyawan');
        $pelanggan = $this->buatPelanggan();
        [$modelId, $warnaId] = $this->buatModelDenganWarna();
        $standar = $this->idStandar('4R');
        DB::table('pigura_standar')->where('id', $standar)->update(['harga' => 20000]);
        $this->setStok('pigura_standar', $standar, 10);

        $this->actingAs($karyawan)
            ->post(route('pesanan.pesanan.store'), $this->payloadStandar($pelanggan, $standar, $modelId, $warnaId, 3))
            ->assertSessionHasNoErrors();

        $pesanan = DB::table('pesanan')->where('pelanggan_id', $pelanggan)->first();
        $this->assertSame('diterima', $pesanan->status);
        $this->assertSame('toko', $pesanan->asal);
        $this->assertSame($karyawan->id, (int) $pesanan->dicatat_oleh);
        $this->assertMatchesRegularExpression('/^PM-\d{8}-\d{4}$/', $pesanan->no_nota);
        $this->assertSame(7, $this->stokSekarang('pigura_standar', $standar)); // dipotong prosedur
        $this->assertEquals(210000, (new PesananService())->tagihan($pesanan->id)->total_harga); // (model 50.000 + ukuran 20.000) x 3
    }

    public function test_stok_kurang_pesanan_tersimpan_dengan_status_menunggu_bahan(): void
    {
        $this->butuhDatabaseTes();
        $karyawan = $this->buatUser('karyawan');
        $pelanggan = $this->buatPelanggan();
        [$modelId, $warnaId] = $this->buatModelDenganWarna();
        $standar = $this->idStandar('5R');
        $this->setStok('pigura_standar', $standar, 1);

        $this->actingAs($karyawan)
            ->post(route('pesanan.pesanan.store'), $this->payloadStandar($pelanggan, $standar, $modelId, $warnaId, 3))
            ->assertSessionHas('peringatan');

        $pesanan = DB::table('pesanan')->where('pelanggan_id', $pelanggan)->first();
        $this->assertSame('menunggu_bahan', $pesanan->status);
        $this->assertSame($karyawan->id, (int) $pesanan->dicatat_oleh);
        $this->assertSame(1, $this->stokSekarang('pigura_standar', $standar)); // stok tidak dipotong
    }

    public function test_pesanan_custom_harga_dari_model_dan_nomor_nota_unik(): void
    {
        $this->butuhDatabaseTes();
        $karyawan = $this->buatUser('karyawan');
        $pelanggan = $this->buatPelanggan();
        [$modelId, $warnaId] = $this->buatModelDenganWarna(75000);
        $item = ['model_id' => $modelId, 'warna_id' => $warnaId, 'jumlah' => 2, 'panjang_cm' => 40, 'lebar_cm' => 60];

        foreach ([1, 2] as $_) {
            $this->actingAs($karyawan)->post(route('pesanan.pesanan.store'), [
                'jenis' => 'custom', 'pelanggan_id' => $pelanggan, 'items' => [$item],
            ])->assertSessionHasNoErrors();
        }

        $pesanan = DB::table('pesanan')->where('pelanggan_id', $pelanggan)->get();
        $this->assertCount(2, $pesanan->pluck('no_nota')->unique());
        $this->assertSame('diterima', $pesanan->first()->status); // custom tidak butuh stok standar
        $this->assertEquals(150000, (new PesananService())->tagihan($pesanan->first()->id)->total_harga);
        $this->assertNull(DB::table('detail_pesanan')->where('pesanan_id', $pesanan->first()->id)->value('pigura_standar_id'));
    }

    // --- Tes yang tidak memanggil prosedur (aman di database mana pun) ---

    public function test_warna_milik_model_lain_ditolak(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $pelanggan = $this->buatPelanggan();
        [$modelA] = $this->buatModelDenganWarna();
        [, $warnaB] = $this->buatModelDenganWarna();

        $this->actingAs($karyawan)
            ->post(route('pesanan.pesanan.store'), [
                'jenis' => 'custom', 'pelanggan_id' => $pelanggan,
                'items' => [['model_id' => $modelA, 'warna_id' => $warnaB, 'jumlah' => 1, 'panjang_cm' => 20, 'lebar_cm' => 30]],
            ])->assertSessionHasErrors('items.0.warna_id');

        $this->assertSame(0, DB::table('pesanan')->where('pelanggan_id', $pelanggan)->count());
    }

    public function test_custom_wajib_panjang_lebar_dan_standar_wajib_ukuran(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $pelanggan = $this->buatPelanggan();
        [$modelId, $warnaId] = $this->buatModelDenganWarna();

        $this->actingAs($karyawan)->post(route('pesanan.pesanan.store'), [
            'jenis' => 'custom', 'pelanggan_id' => $pelanggan,
            'items' => [['model_id' => $modelId, 'warna_id' => $warnaId, 'jumlah' => 2]],
        ])->assertSessionHasErrors(['items.0.panjang_cm', 'items.0.lebar_cm']);

        $this->actingAs($karyawan)->post(route('pesanan.pesanan.store'), [
            'jenis' => 'standar', 'pelanggan_id' => $pelanggan,
            'items' => [['model_id' => $modelId, 'warna_id' => $warnaId, 'jumlah' => 2]],
        ])->assertSessionHasErrors('items.0.pigura_standar_id');
    }

    public function test_kontak_dihubungi_maksimal_20_karakter(): void
    {
        [$modelId, $warnaId] = $this->buatModelDenganWarna();

        $this->actingAs($this->buatUser('karyawan'))->post(route('pesanan.pesanan.store'), [
            'jenis' => 'custom', 'pelanggan_id' => $this->buatPelanggan(), 'kontak_dihubungi' => str_repeat('1', 21),
            'items' => [['model_id' => $modelId, 'warna_id' => $warnaId, 'jumlah' => 1, 'panjang_cm' => 10, 'lebar_cm' => 10]],
        ])->assertSessionHasErrors('kontak_dihubungi');
    }

    public function test_pelanggan_tidak_boleh_membuka_daftar_pesanan_staf(): void
    {
        $this->actingAs($this->buatUser('pelanggan'))
            ->get(route('pesanan.pesanan.index'))->assertForbidden();
    }

    public function test_endpoint_json_warna_per_model(): void
    {
        [$modelId, $warnaId] = $this->buatModelDenganWarna();

        $this->actingAs($this->buatUser('pelanggan'))
            ->getJson(route('pesanan.data.warna', $modelId))
            ->assertOk()
            ->assertJsonFragment(['id' => $warnaId]);
    }

    public function test_daftar_pesanan_bisa_difilter_status(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $pelanggan = $this->buatPelanggan();
        $menunggu = $this->buatPesanan($pelanggan);
        $diterima = $this->buatPesanan($pelanggan, ['status' => 'diterima', 'dicatat_oleh' => $karyawan->id]);

        $res = $this->actingAs($karyawan)
            ->get(route('pesanan.pesanan.index', ['status' => 'diterima']))->assertOk();

        $ids = $res->viewData('pesanan')->pluck('id');
        $this->assertTrue($ids->contains($diterima));
        $this->assertFalse($ids->contains($menunggu));
    }

    public function test_daftar_pesanan_default_hanya_menampilkan_pesanan_berjalan(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $pelanggan = $this->buatPelanggan();
        $dikerjakan = $this->buatPesanan($pelanggan, ['status' => 'dikerjakan', 'dicatat_oleh' => $karyawan->id]);
        $selesai = $this->buatPesanan($pelanggan, ['status' => 'selesai', 'dicatat_oleh' => $karyawan->id]);
        $diserahkan = $this->buatPesanan($pelanggan, ['status' => 'diambil_diantar', 'dicatat_oleh' => $karyawan->id]);

        // Default (tanpa filter status): hanya pesanan aktif, tidak menampilkan selesai/diserahkan
        $idsDefault = $this->actingAs($karyawan)
            ->get(route('pesanan.pesanan.index'))
            ->assertOk()
            ->viewData('pesanan')
            ->pluck('id');
        $this->assertTrue($idsDefault->contains($dikerjakan));
        $this->assertFalse($idsDefault->contains($selesai));
        $this->assertFalse($idsDefault->contains($diserahkan));

        // Tab Selesai: menampilkan pesanan selesai
        $idsSelesai = $this->actingAs($karyawan)
            ->get(route('pesanan.pesanan.index', ['status' => 'selesai']))
            ->assertOk()
            ->viewData('pesanan')
            ->pluck('id');
        $this->assertTrue($idsSelesai->contains($selesai));
        $this->assertFalse($idsSelesai->contains($dikerjakan));

        // Tab Semua: menampilkan semua status
        $idsSemua = $this->actingAs($karyawan)
            ->get(route('pesanan.pesanan.index', ['status' => 'semua']))
            ->assertOk()
            ->viewData('pesanan')
            ->pluck('id');
        $this->assertTrue($idsSemua->contains($dikerjakan));
        $this->assertTrue($idsSemua->contains($selesai));
        $this->assertTrue($idsSemua->contains($diserahkan));
    }

    public function test_halaman_catat_pesanan_toko_hanya_menampilkan_pelanggan_walk_in(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $walkIn = $this->buatPelanggan(null, 'Pembeli WalkIn');
        $daring = $this->buatPelanggan($this->buatUser('pelanggan'), 'Akun Daring');

        $res = $this->actingAs($karyawan)
            ->get(route('pesanan.pesanan.create'))
            ->assertOk();

        $ids = $res->viewData('pelanggan')->pluck('id');
        $this->assertTrue($ids->contains($walkIn));
        $this->assertFalse($ids->contains($daring));
    }

    public function test_catat_pesanan_toko_bisa_tambah_pelanggan_walk_in_baru_langsung(): void
    {
        $this->butuhDatabaseTes();
        $karyawan = $this->buatUser('karyawan');
        [$modelId, $warnaId] = $this->buatModelDenganWarna(75000);
        $namaBaru = 'WalkIn Baru ' . uniqid();

        $this->actingAs($karyawan)->post(route('pesanan.pesanan.store'), [
            'jenis'                => 'custom',
            'mode_pelanggan'       => 'baru',
            'pelanggan_baru_nama'  => $namaBaru,
            'pelanggan_baru_no_hp' => '08123450099',
            'pelanggan_baru_jenis' => 'individu',
            'items'                => [['model_id' => $modelId, 'warna_id' => $warnaId, 'jumlah' => 1, 'panjang_cm' => 30, 'lebar_cm' => 40]],
        ])->assertSessionHasNoErrors();

        $pelanggan = DB::table('pelanggan')->where('nama', $namaBaru)->first();
        $this->assertNotNull($pelanggan);
        $this->assertNull($pelanggan->user_id);
        $this->assertDatabaseHas('pesanan', [
            'pelanggan_id' => $pelanggan->id,
            'asal'         => 'toko',
            'status'       => 'diterima',
        ]);
    }
}
