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

    public function test_hanya_pemilik_yang_boleh_kelola_akun_pembayaran(): void
    {
        $this->actingAs($this->buatUser('karyawan'))
            ->get(route('pesanan.akun-pembayaran.index'))->assertForbidden();

        $this->actingAs($this->buatUser('pelanggan'))
            ->get(route('pesanan.akun-pembayaran.index'))->assertForbidden();

        $this->actingAs($this->buatUser('pemilik'))
            ->get(route('pesanan.akun-pembayaran.index'))->assertOk();
    }

    public function test_pemilik_membuat_akun_transfer_dan_qris_serta_toggle_aktif(): void
    {
        Storage::fake('public');
        $pemilik = $this->buatUser('pemilik');

        $this->actingAs($pemilik)->post(route('pesanan.akun-pembayaran.store'), [
            'metode'      => 'transfer',
            'atas_nama'   => 'Pigura Matahari',
            'nama_bank'   => 'BRI',
            'no_rekening' => '9876543210',
        ])->assertRedirect(route('pesanan.akun-pembayaran.index'));

        $transfer = DB::table('akun_pembayaran')->where('no_rekening', '9876543210')->first();
        $this->assertNotNull($transfer);
        $this->assertSame(1, (int) $transfer->aktif);

        $this->actingAs($pemilik)->patch(route('pesanan.akun-pembayaran.aktif', $transfer->id))
            ->assertRedirect();
        $this->assertDatabaseHas('akun_pembayaran', ['id' => $transfer->id, 'aktif' => 0]);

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
}
