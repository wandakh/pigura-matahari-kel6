<?php

namespace Tests\Feature;

use App\Services\PesananService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PembayaranDaringTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    /** @return array{0:\App\Models\User,1:int,2:int,3:\App\Models\User} [pelanggan, pesanan, akun, karyawan] */
    private function siap(float $total = 100000, string $status = 'diterima'): array
    {
        Storage::fake('public');
        $user = $this->buatUser('pelanggan');
        $karyawan = $this->buatUser('karyawan');
        $pesanan = $this->buatPesanan($this->buatPelanggan($user), ['asal' => 'daring', 'status' => $status, 'dicatat_oleh' => $karyawan->id], $total);

        return [$user, $pesanan, $this->buatAkunPembayaran('transfer'), $karyawan];
    }

    private function unggah($user, int $pesanan, int $akun, array $o = [])
    {
        return $this->actingAs($user)->post(route('pesanan.saya.bayar.store', $pesanan), $o + [
            'jenis' => 'dp', 'metode' => 'transfer', 'nominal' => 50000, 'akun_pembayaran_id' => $akun,
            'bukti' => UploadedFile::fake()->image('bukti.jpg'), 'no_referensi' => 'TRX1',
        ]);
    }

    public function test_unggah_bukti_membuat_pembayaran_menunggu_verifikasi_dan_belum_mengurangi_tagihan(): void
    {
        [$user, $pesanan, $akun] = $this->siap();

        $this->unggah($user, $pesanan, $akun)->assertSessionHasNoErrors();

        $bayar = DB::table('pembayaran')->where('pesanan_id', $pesanan)->first();
        $this->assertSame('menunggu_verifikasi', $bayar->status);
        $this->assertSame($user->id, (int) $bayar->dibuat_oleh);
        $this->assertNotNull($bayar->bukti_path);
        Storage::disk('public')->assertExists($bayar->bukti_path);
        $this->assertEquals(100000, (new PesananService())->tagihan($pesanan)->sisa_tagihan); // belum terverifikasi
    }

    public function test_hanya_satu_pembayaran_menunggu_dalam_satu_waktu(): void
    {
        [$user, $pesanan, $akun] = $this->siap();

        $this->unggah($user, $pesanan, $akun)->assertSessionHasNoErrors();
        $this->unggah($user, $pesanan, $akun, ['jenis' => 'pelunasan', 'nominal' => 100000, 'bukti' => UploadedFile::fake()->image('b2.jpg')])
            ->assertSessionHasErrors('pembayaran');
        $this->assertSame(1, DB::table('pembayaran')->where('pesanan_id', $pesanan)->count());
    }

    public function test_dp_di_bawah_minimal_ditolak_dan_file_tidak_tersimpan(): void
    {
        if (PesananService::DP_MINIMAL_PERSEN <= 0) {
            $this->markTestSkipped('Aturan DP minimal dimatikan.');
        }
        [$user, $pesanan, $akun] = $this->siap();

        $this->unggah($user, $pesanan, $akun, ['nominal' => 1000])->assertSessionHasErrors('nominal');

        $this->assertSame(0, DB::table('pembayaran')->where('pesanan_id', $pesanan)->count());
        $this->assertSame([], Storage::disk('public')->allFiles('bukti-bayar'));
    }

    public function test_bukti_wajib_gambar_dan_metode_tunai_tidak_tersedia_untuk_pelanggan(): void
    {
        [$user, $pesanan, $akun] = $this->siap();

        $this->unggah($user, $pesanan, $akun, ['bukti' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('bukti');
        $this->unggah($user, $pesanan, $akun, ['metode' => 'tunai'])->assertSessionHasErrors('metode');
    }

    public function test_akun_nonaktif_atau_beda_metode_ditolak(): void
    {
        [$user, $pesanan] = $this->siap();
        $mati = $this->buatAkunPembayaran('transfer', ['aktif' => 0]);
        $qris = $this->buatAkunPembayaran('qris');

        $this->unggah($user, $pesanan, $mati)->assertSessionHasErrors('akun_pembayaran_id');
        $this->unggah($user, $pesanan, $qris)->assertSessionHasErrors('akun_pembayaran_id'); // metode transfer, akun qris
    }

    public function test_pesanan_belum_dikonfirmasi_atau_milik_orang_lain(): void
    {
        [$user, $menunggu, $akun] = $this->siap(100000, 'menunggu_konfirmasi');
        $this->unggah($user, $menunggu, $akun)->assertSessionHasErrors('pembayaran');

        [, $milikOrang] = $this->siap();
        $this->unggah($user, $milikOrang, $akun)->assertNotFound();
    }

    public function test_staf_menyetujui_bukti_dan_tagihan_berkurang(): void
    {
        [$user, $pesanan, $akun, $karyawan] = $this->siap();
        $this->unggah($user, $pesanan, $akun);
        $id = DB::table('pembayaran')->where('pesanan_id', $pesanan)->value('id');

        $this->actingAs($karyawan)->get(route('pesanan.verifikasi.index'))->assertOk();
        $this->actingAs($karyawan)->patch(route('pesanan.verifikasi.setujui', $id))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pembayaran', ['id' => $id, 'status' => 'terverifikasi', 'diverifikasi_oleh' => $karyawan->id]);
        $this->assertEquals(50000, (new PesananService())->tagihan($pesanan)->sisa_tagihan);
    }

    public function test_tolak_wajib_catatan_dan_tidak_mengurangi_tagihan(): void
    {
        [$user, $pesanan, $akun, $karyawan] = $this->siap();
        $this->unggah($user, $pesanan, $akun);
        $id = DB::table('pembayaran')->where('pesanan_id', $pesanan)->value('id');

        $this->actingAs($karyawan)->patch(route('pesanan.verifikasi.tolak', $id))->assertSessionHasErrors('catatan');
        $this->actingAs($karyawan)->patch(route('pesanan.verifikasi.tolak', $id), ['catatan' => 'Bukti buram'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pembayaran', ['id' => $id, 'status' => 'ditolak', 'catatan' => 'Bukti buram']);
        $this->assertEquals(100000, (new PesananService())->tagihan($pesanan)->sisa_tagihan);
    }

    public function test_persetujuan_yang_melebihi_total_ditolak_trigger_dengan_pesan_jelas(): void
    {
        [, $pesanan, $akun, $karyawan] = $this->siap(100000);
        $user = $this->buatUser('pelanggan');
        // dua pembayaran menunggu (dibuat langsung, melewati aturan satu-per-satu) yang bila disetujui semua melebihi total
        $a = $this->buatPembayaran($pesanan, $user->id, 80000, ['metode' => 'transfer', 'akun_pembayaran_id' => $akun, 'status' => 'menunggu_verifikasi']);
        $b = $this->buatPembayaran($pesanan, $user->id, 80000, ['metode' => 'transfer', 'akun_pembayaran_id' => $akun, 'status' => 'menunggu_verifikasi']);

        $this->actingAs($karyawan)->patch(route('pesanan.verifikasi.setujui', $a))->assertSessionHasNoErrors();
        $this->actingAs($karyawan)->patch(route('pesanan.verifikasi.setujui', $b))->assertSessionHasErrors('verifikasi');

        $this->assertDatabaseHas('pembayaran', ['id' => $b, 'status' => 'menunggu_verifikasi']);
    }

    public function test_pelanggan_tidak_boleh_memverifikasi(): void
    {
        $this->actingAs($this->buatUser('pelanggan'))->get(route('pesanan.verifikasi.index'))->assertForbidden();
    }
}
