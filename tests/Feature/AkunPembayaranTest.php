<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class AkunPembayaranTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    public function test_hanya_pemilik_boleh_mengelola(): void
    {
        $this->actingAs($this->buatUser('karyawan'))->get(route('pesanan.akun-pembayaran.index'))->assertForbidden();
        $this->actingAs($this->buatUser('pelanggan'))->get(route('pesanan.akun-pembayaran.index'))->assertForbidden();
    }

    public function test_tambah_rekening_transfer_wajib_bank_dan_nomor(): void
    {
        $pemilik = $this->buatUser('pemilik');

        $this->actingAs($pemilik)->post(route('pesanan.akun-pembayaran.store'), ['metode' => 'transfer', 'atas_nama' => 'Toko'])
            ->assertSessionHasErrors(['nama_bank', 'no_rekening']);

        $this->actingAs($pemilik)->post(route('pesanan.akun-pembayaran.store'), [
            'metode' => 'transfer', 'atas_nama' => 'Toko ' . uniqid(), 'nama_bank' => 'BRI', 'no_rekening' => '9988776655',
        ])->assertRedirect(route('pesanan.akun-pembayaran.index'));

        $this->assertDatabaseHas('akun_pembayaran', ['metode' => 'transfer', 'nama_bank' => 'BRI', 'no_rekening' => '9988776655', 'aktif' => 1]);
    }

    public function test_tambah_qris_wajib_gambar_dan_gambar_tersimpan(): void
    {
        Storage::fake('public');
        $pemilik = $this->buatUser('pemilik');
        $nama = 'Qris ' . uniqid();

        $this->actingAs($pemilik)->post(route('pesanan.akun-pembayaran.store'), ['metode' => 'qris', 'atas_nama' => $nama])
            ->assertSessionHasErrors('gambar_qris');

        $this->actingAs($pemilik)->post(route('pesanan.akun-pembayaran.store'), [
            'metode' => 'qris', 'atas_nama' => $nama, 'gambar_qris' => UploadedFile::fake()->image('qris.png'),
        ])->assertSessionHasNoErrors();

        $path = DB::table('akun_pembayaran')->where('atas_nama', $nama)->value('gambar_qris');
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_ubah_akun_dan_nonaktifkan(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $id = $this->buatAkunPembayaran('transfer');

        $this->actingAs($pemilik)->put(route('pesanan.akun-pembayaran.update', $id), [
            'metode' => 'transfer', 'atas_nama' => 'Nama Baru', 'nama_bank' => 'Mandiri', 'no_rekening' => '111222333',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('akun_pembayaran', ['id' => $id, 'atas_nama' => 'Nama Baru', 'nama_bank' => 'Mandiri']);

        $this->actingAs($pemilik)->patch(route('pesanan.akun-pembayaran.aktif', $id))->assertRedirect();
        $this->assertDatabaseHas('akun_pembayaran', ['id' => $id, 'aktif' => 0]);
    }

    public function test_ubah_transfer_menjadi_qris_tanpa_gambar_ditolak(): void
    {
        $id = $this->buatAkunPembayaran('transfer');

        $this->actingAs($this->buatUser('pemilik'))->put(route('pesanan.akun-pembayaran.update', $id), [
            'metode' => 'qris', 'atas_nama' => 'Nama',
        ])->assertSessionHasErrors('gambar_qris');
        $this->assertDatabaseHas('akun_pembayaran', ['id' => $id, 'metode' => 'transfer']);
    }
}
