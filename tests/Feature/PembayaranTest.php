<?php

namespace Tests\Feature;

use App\Services\PesananService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    public function test_karyawan_mencatat_pembayaran_toko_tunai_dan_pelunasan_langsung_terverifikasi(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $pelanggan = $this->buatPelanggan();
        $pesanan = $this->buatPesanan($pelanggan, [
            'asal'         => 'toko',
            'status'       => 'diterima',
            'dicatat_oleh' => $karyawan->id,
        ], 100000);

        // DP di bawah 25% ditolak
        $this->actingAs($karyawan)->post(route('pesanan.pembayaran.store', $pesanan), [
            'jenis'   => 'dp',
            'metode'  => 'tunai',
            'nominal' => 10000,
        ])->assertSessionHasErrors('nominal');

        // DP 40% tunai langsung terverifikasi
        $this->actingAs($karyawan)->post(route('pesanan.pembayaran.store', $pesanan), [
            'jenis'   => 'dp',
            'metode'  => 'tunai',
            'nominal' => 40000,
        ])->assertRedirect(route('pesanan.pesanan.show', $pesanan));

        $this->assertEquals(60000, (new PesananService())->tagihan($pesanan)->sisa_tagihan);

        // Pelunasan lewat transfer
        $akun = $this->buatAkunPembayaran('transfer');
        $ref = 'TRF-' . uniqid();
        $this->actingAs($karyawan)->post(route('pesanan.pembayaran.store', $pesanan), [
            'jenis'              => 'pelunasan',
            'metode'             => 'transfer',
            'nominal'            => 60000,
            'akun_pembayaran_id' => $akun,
            'no_referensi'       => $ref,
        ])->assertRedirect(route('pesanan.pesanan.show', $pesanan));

        $this->assertEquals(0, (new PesananService())->tagihan($pesanan)->sisa_tagihan);

        // Nomor referensi yang sudah terverifikasi tidak boleh dipakai ulang di pesanan lain
        $pesananLain = $this->buatPesanan($pelanggan, ['asal' => 'toko', 'status' => 'diterima', 'dicatat_oleh' => $karyawan->id], 100000);
        $this->actingAs($karyawan)->post(route('pesanan.pembayaran.store', $pesananLain), [
            'jenis'              => 'dp',
            'metode'             => 'transfer',
            'nominal'            => 50000,
            'akun_pembayaran_id' => $akun,
            'no_referensi'       => $ref,
        ])->assertSessionHasErrors('no_referensi');
    }

    public function test_pembayaran_tunai_ditolak_untuk_pesanan_daring(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $pelanggan = $this->buatPelanggan();
        $pesanan = $this->buatPesanan($pelanggan, [
            'asal'         => 'daring',
            'status'       => 'diterima',
            'dicatat_oleh' => $karyawan->id,
        ], 100000);

        $this->actingAs($karyawan)->post(route('pesanan.pembayaran.store', $pesanan), [
            'jenis'   => 'dp',
            'metode'  => 'tunai',
            'nominal' => 50000,
        ])->assertSessionHasErrors('metode');
    }

    public function test_pelanggan_unggah_bukti_qris_lalu_karyawan_tolak_dan_verifikasi(): void
    {
        Storage::fake('public');
        $userPelanggan = $this->buatUser('pelanggan');
        $pelangganId = $this->buatPelanggan($userPelanggan);
        $karyawan = $this->buatUser('karyawan');
        $akunQris = $this->buatAkunPembayaran('qris');

        $pesanan = $this->buatPesanan($pelangganId, [
            'asal'         => 'daring',
            'status'       => 'diterima',
            'dicatat_oleh' => $karyawan->id,
        ], 100000);

        // Pelanggan unggah bukti pelunasan langsung lewat QRIS statis -> menunggu_verifikasi
        $this->actingAs($userPelanggan)->post(route('pesanan.saya.pembayaran.store', $pesanan), [
            'jenis'              => 'pelunasan',
            'metode'             => 'qris',
            'nominal'            => 100000,
            'akun_pembayaran_id' => $akunQris,
            'bukti'              => UploadedFile::fake()->image('bukti-qris.jpg', 300, 300),
            'no_referensi'       => 'RRN-' . uniqid(),
        ])->assertRedirect(route('pesanan.saya.show', $pesanan));

        $bayar = DB::table('pembayaran')->where('pesanan_id', $pesanan)->first();
        $this->assertSame('menunggu_verifikasi', $bayar->status);
        $this->assertEquals(100000, (new PesananService())->tagihan($pesanan)->sisa_tagihan);

        // Karyawan tolak wajib alasan
        $this->actingAs($karyawan)->patch(route('pesanan.verifikasi.tolak', $bayar->id), ['catatan' => ''])
            ->assertSessionHasErrors('catatan');

        $this->actingAs($karyawan)->patch(route('pesanan.verifikasi.tolak', $bayar->id), ['catatan' => 'Foto buram'])
            ->assertRedirect(route('pesanan.verifikasi.index'));

        // Unggah ulang lalu verifikasi -> lunas (sisa 0)
        $this->actingAs($userPelanggan)->post(route('pesanan.saya.pembayaran.store', $pesanan), [
            'jenis'              => 'pelunasan',
            'metode'             => 'qris',
            'nominal'            => 100000,
            'akun_pembayaran_id' => $akunQris,
            'bukti'              => UploadedFile::fake()->image('bukti-qris-2.jpg', 300, 300),
        ])->assertRedirect(route('pesanan.saya.show', $pesanan));

        $bayarBaru = DB::table('pembayaran')->where('pesanan_id', $pesanan)->orderByDesc('id')->first();
        $this->actingAs($karyawan)->patch(route('pesanan.verifikasi.terima', $bayarBaru->id), [
            'no_referensi' => 'RRN-OK-' . uniqid(),
        ])->assertRedirect(route('pesanan.verifikasi.index'));

        $this->assertEquals(0, (new PesananService())->tagihan($pesanan)->sisa_tagihan);
    }

    public function test_pelanggan_tidak_bisa_unggah_bukti_untuk_pesanan_orang_lain(): void
    {
        Storage::fake('public');
        $pelangganA = $this->buatUser('pelanggan');
        $this->buatPelanggan($pelangganA);
        $pelangganB = $this->buatPelanggan();
        $akun = $this->buatAkunPembayaran('transfer');

        $pesananOrangLain = $this->buatPesanan($pelangganB, ['asal' => 'daring', 'status' => 'diterima'], 100000);

        $this->actingAs($pelangganA)->post(route('pesanan.saya.pembayaran.store', $pesananOrangLain), [
            'jenis'              => 'dp',
            'metode'             => 'transfer',
            'nominal'            => 50000,
            'akun_pembayaran_id' => $akun,
            'bukti'              => UploadedFile::fake()->image('bukti.jpg', 200, 200),
        ])->assertNotFound();
    }
}
