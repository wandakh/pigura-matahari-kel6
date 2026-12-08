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

    public function test_hanya_pemilik_yang_boleh_kelola_akun_pembayaran(): void
    {
        $this->actingAs($this->buatUser('karyawan'))
            ->get(route('pesanan.akun-pembayaran.index'))->assertForbidden();

        $this->actingAs($this->buatUser('pelanggan'))
            ->get(route('pesanan.akun-pembayaran.index'))->assertForbidden();

        $this->actingAs($this->buatUser('pemilik'))
            ->get(route('pesanan.akun-pembayaran.index'))->assertOk();
    }

    public function test_pemilik_membuat_akun_transfer_dan_qris(): void
    {
        Storage::fake('public');
        $pemilik = $this->buatUser('pemilik');

        $this->actingAs($pemilik)->post(route('pesanan.akun-pembayaran.store'), [
            'metode'      => 'transfer',
            'atas_nama'   => 'Pigura Matahari',
            'nama_bank'   => 'BRI',
            'no_rekening' => '9876543210',
        ])->assertRedirect(route('pesanan.akun-pembayaran.index'));

        $this->assertDatabaseHas('akun_pembayaran', [
            'metode'      => 'transfer',
            'nama_bank'   => 'BRI',
            'no_rekening' => '9876543210',
            'aktif'       => 1,
        ]);

        $this->actingAs($pemilik)->post(route('pesanan.akun-pembayaran.store'), [
            'metode'      => 'qris',
            'atas_nama'   => 'QRIS Matahari',
            'gambar_qris' => UploadedFile::fake()->image('qris.png', 200, 200),
        ])->assertRedirect(route('pesanan.akun-pembayaran.index'));

        $qris = DB::table('akun_pembayaran')->where('atas_nama', 'QRIS Matahari')->first();
        $this->assertNotNull($qris);
        $this->assertNotNull($qris->gambar_qris);
        Storage::disk('public')->assertExists($qris->gambar_qris);
    }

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

        $this->assertDatabaseHas('pembayaran', [
            'pesanan_id'        => $pesanan,
            'jenis'             => 'dp',
            'metode'            => 'tunai',
            'status'            => 'terverifikasi',
            'dibuat_oleh'       => $karyawan->id,
            'diverifikasi_oleh' => $karyawan->id,
        ]);
        $this->assertEquals(60000, (new PesananService())->tagihan($pesanan)->sisa_tagihan);

        // Pelunasan lewat transfer
        $akun = $this->buatAkunPembayaran('transfer');
        $this->actingAs($karyawan)->post(route('pesanan.pembayaran.store', $pesanan), [
            'jenis'              => 'pelunasan',
            'metode'             => 'transfer',
            'nominal'            => 60000,
            'akun_pembayaran_id' => $akun,
            'no_referensi'       => 'TRF-001',
        ])->assertRedirect(route('pesanan.pesanan.show', $pesanan));

        $this->assertEquals(0, (new PesananService())->tagihan($pesanan)->sisa_tagihan);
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

    public function test_pelanggan_unggah_bukti_daring_lalu_karyawan_verifikasi_dan_tolak(): void
    {
        Storage::fake('public');
        $userPelanggan = $this->buatUser('pelanggan');
        $pelangganId = $this->buatPelanggan($userPelanggan);
        $karyawan = $this->buatUser('karyawan');
        $akunTransfer = $this->buatAkunPembayaran('transfer');

        $pesanan = $this->buatPesanan($pelangganId, [
            'asal'         => 'daring',
            'status'       => 'diterima',
            'dicatat_oleh' => $karyawan->id,
        ], 100000);

        // Pelanggan unggah bukti DP -> status menunggu_verifikasi, belum mengurangi sisa tagihan
        $this->actingAs($userPelanggan)->post(route('pesanan.saya.pembayaran.store', $pesanan), [
            'jenis'              => 'dp',
            'metode'             => 'transfer',
            'nominal'            => 50000,
            'akun_pembayaran_id' => $akunTransfer,
            'bukti'              => UploadedFile::fake()->image('bukti.jpg', 300, 300),
            'no_referensi'       => 'MUTASI-123',
        ])->assertRedirect(route('pesanan.saya.show', $pesanan));

        $bayar = DB::table('pembayaran')->where('pesanan_id', $pesanan)->first();
        $this->assertSame('menunggu_verifikasi', $bayar->status);
        $this->assertEquals(100000, (new PesananService())->tagihan($pesanan)->sisa_tagihan);
        Storage::disk('public')->assertExists($bayar->bukti_path);

        // Karyawan menolak tanpa alasan harus gagal validasi
        $this->actingAs($karyawan)->patch(route('pesanan.verifikasi.tolak', $bayar->id), [
            'catatan' => '',
        ])->assertSessionHasErrors('catatan');

        // Karyawan menolak dengan alasan
        $this->actingAs($karyawan)->patch(route('pesanan.verifikasi.tolak', $bayar->id), [
            'catatan' => 'Nominal transfer tidak terlihat jelas.',
        ])->assertRedirect(route('pesanan.verifikasi.index'));

        $this->assertDatabaseHas('pembayaran', [
            'id'                => $bayar->id,
            'status'            => 'ditolak',
            'diverifikasi_oleh' => $karyawan->id,
        ]);

        // Pelanggan mengunggah ulang bukti baru, lalu karyawan memverifikasi
        $this->actingAs($userPelanggan)->post(route('pesanan.saya.pembayaran.store', $pesanan), [
            'jenis'              => 'dp',
            'metode'             => 'transfer',
            'nominal'            => 50000,
            'akun_pembayaran_id' => $akunTransfer,
            'bukti'              => UploadedFile::fake()->image('bukti2.jpg', 300, 300),
        ])->assertRedirect(route('pesanan.saya.show', $pesanan));

        $bayarBaru = DB::table('pembayaran')->where('pesanan_id', $pesanan)->orderByDesc('id')->first();

        $this->actingAs($karyawan)->patch(route('pesanan.verifikasi.terima', $bayarBaru->id))
            ->assertRedirect(route('pesanan.verifikasi.index'));

        $this->assertDatabaseHas('pembayaran', [
            'id'                => $bayarBaru->id,
            'status'            => 'terverifikasi',
            'diverifikasi_oleh' => $karyawan->id,
        ]);
        $this->assertEquals(50000, (new PesananService())->tagihan($pesanan)->sisa_tagihan);
    }

    public function test_pelanggan_tidak_bisa_unggah_bukti_untuk_pesanan_orang_lain(): void
    {
        Storage::fake('public');
        $pelangganA = $this->buatUser('pelanggan');
        $this->buatPelanggan($pelangganA);
        $pelangganB = $this->buatPelanggan();
        $akun = $this->buatAkunPembayaran('transfer');

        $pesananOrangLain = $this->buatPesanan($pelangganB, [
            'asal'   => 'daring',
            'status' => 'diterima',
        ], 100000);

        $this->actingAs($pelangganA)->post(route('pesanan.saya.pembayaran.store', $pesananOrangLain), [
            'jenis'              => 'dp',
            'metode'             => 'transfer',
            'nominal'            => 50000,
            'akun_pembayaran_id' => $akun,
            'bukti'              => UploadedFile::fake()->image('bukti.jpg', 200, 200),
        ])->assertNotFound();
    }
}
