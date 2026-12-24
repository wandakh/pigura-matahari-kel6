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
        $this->assertEquals(160000, (new PesananService())->tagihan($pesanan->id)->total_harga); // (model 50.000 + ukuran 30.000) x 2
        $this->assertSame(5, $this->stokSekarang('pigura_standar', $standar));
    }

    public function test_harga_pesanan_standar_mengikuti_model_ditambah_biaya_ukuran(): void
    {
        [$user, $pelangganId] = $this->pelangganLogin();
        [$modelA, $warnaA] = $this->buatModelDenganWarna(120000);
        [$modelB, $warnaB] = $this->buatModelDenganWarna(65000);
        $standar = $this->idStandar('4R');
        DB::table('pigura_standar')->where('id', $standar)->update(['harga' => 15000]);

        $this->actingAs($user)->post(route('pesanan.saya.store'), [
            'jenis' => 'standar',
            'items' => [
                ['model_id' => $modelA, 'warna_id' => $warnaA, 'pigura_standar_id' => $standar, 'jumlah' => 2],
                ['model_id' => $modelB, 'warna_id' => $warnaB, 'pigura_standar_id' => $standar, 'jumlah' => 1],
            ],
        ])->assertSessionHasNoErrors();

        $pesanan = DB::table('pesanan')->where('pelanggan_id', $pelangganId)->orderByDesc('id')->first();
        // Item A: (120.000 + 15.000) x 2 = 270.000, Item B: (65.000 + 15.000) x 1 = 80.000 -> total 350.000
        $this->assertEquals(350000, (new PesananService())->tagihan($pesanan->id)->total_harga);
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

    public function test_pelanggan_konfirmasi_barang_diterima_dan_tampil_di_dashboard(): void
    {
        [$user, $pelangganId] = $this->pelangganLogin();
        $karyawan = $this->buatUser('karyawan');
        $akun = $this->buatAkunPembayaran('transfer');

        $pesanan = $this->buatPesanan($pelangganId, [
            'asal'         => 'daring',
            'status'       => 'selesai',
            'dicatat_oleh' => $karyawan->id,
        ], 150000);

        // Belum lunas -> ditolak
        $this->actingAs($user)
            ->patch(route('pesanan.saya.diterima', $pesanan), ['metode_penyerahan' => 'diambil'])
            ->assertSessionHasErrors('status');

        // Lunasi pembayaran (terverifikasi)
        $this->buatPembayaran($pesanan, $user->id, 150000, [
            'jenis'              => 'pelunasan',
            'metode'             => 'transfer',
            'akun_pembayaran_id' => $akun,
            'status'             => 'terverifikasi',
            'diverifikasi_oleh'  => $karyawan->id,
        ]);

        // Halaman detail menampilkan form konfirmasi barang diterima
        $this->actingAs($user)
            ->get(route('pesanan.saya.show', $pesanan))
            ->assertOk()
            ->assertSee('Konfirmasi Barang Sudah Diterima');

        // Konfirmasi barang diterima
        $this->actingAs($user)
            ->patch(route('pesanan.saya.diterima', $pesanan), ['metode_penyerahan' => 'diantar'])
            ->assertRedirect(route('pesanan.saya.show', $pesanan))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('pesanan', [
            'id'                => $pesanan,
            'status'            => 'diambil_diantar',
            'metode_penyerahan' => 'diantar',
        ]);
        $this->assertNotNull(DB::table('pesanan')->where('id', $pesanan)->value('tgl_penyerahan'));

        // Halaman detail menampilkan status diterima & mengonsumsi flash message
        $this->actingAs($user)
            ->get(route('pesanan.saya.show', $pesanan))
            ->assertOk()
            ->assertSee('Barang Sudah Diterima');

        // Setelah diterima, pesanan hilang dari daftar aktif dashboard namun tercatat di ringkasan & riwayat Pesanan Saya
        $noNota = DB::table('pesanan')->where('id', $pesanan)->value('no_nota');
        $this->actingAs($user)
            ->get(route('beranda'))
            ->assertOk()
            ->assertDontSee($noNota)
            ->assertSee('1 pesanan barang sudah diterima');

        $this->actingAs($user)
            ->get(route('pesanan.saya.index'))
            ->assertOk()
            ->assertSee($noNota)
            ->assertSee('Barang Sudah Diterima');

        // Tidak boleh mengonfirmasi pesanan milik pelanggan lain
        $milikOrang = $this->buatPesanan($this->buatPelanggan(), ['asal' => 'daring', 'status' => 'selesai'], 100000);
        $this->actingAs($user)
            ->patch(route('pesanan.saya.diterima', $milikOrang))
            ->assertNotFound();
    }

    public function test_penggunaan_promosi_otomatis_memotong_harga_pesanan_dan_tolak_promo_nonaktif(): void
    {
        [$user, $pelangganId] = $this->pelangganLogin();
        $pemilik = $this->buatUser('pemilik');
        [$modelId, $warnaId] = $this->buatModelDenganWarna(100000);
        $standar = $this->idStandar('4R');
        DB::table('pigura_standar')->where('id', $standar)->update(['harga' => 20000]);

        // Promo diskon 20% untuk semua jenis (harga satuan dasar 120.000 -> diskon 24.000 -> 96.000 x 2 = 192.000)
        $promoAktif = DB::table('promosi')->insertGetId([
            'dibuat_oleh'    => $pemilik->id,
            'judul'          => 'Diskon 20% Uji',
            'jenis_potongan' => 'persen',
            'nilai_potongan' => 20,
            'berlaku_untuk'  => 'semua',
            'aktif'          => 1,
        ]);

        $this->actingAs($user)->post(route('pesanan.saya.store'), [
            'jenis'      => 'standar',
            'promosi_id' => $promoAktif,
            'items'      => [['model_id' => $modelId, 'warna_id' => $warnaId, 'pigura_standar_id' => $standar, 'jumlah' => 2]],
        ])->assertSessionHasNoErrors();

        $pesanan = DB::table('pesanan')->where('pelanggan_id', $pelangganId)->orderByDesc('id')->first();
        $this->assertSame($promoAktif, (int) $pesanan->promosi_id);
        $this->assertEquals(192000, (new PesananService())->tagihan($pesanan->id)->total_harga);

        // Promo nonaktif ditolak
        $promoMati = DB::table('promosi')->insertGetId([
            'dibuat_oleh'    => $pemilik->id,
            'judul'          => 'Promo Nonaktif',
            'jenis_potongan' => 'nominal',
            'nilai_potongan' => 15000,
            'berlaku_untuk'  => 'semua',
            'aktif'          => 0,
        ]);

        $this->actingAs($user)->post(route('pesanan.saya.store'), [
            'jenis'      => 'standar',
            'promosi_id' => $promoMati,
            'items'      => [['model_id' => $modelId, 'warna_id' => $warnaId, 'pigura_standar_id' => $standar, 'jumlah' => 1]],
        ])->assertSessionHasErrors('promosi_id');
    }
}
