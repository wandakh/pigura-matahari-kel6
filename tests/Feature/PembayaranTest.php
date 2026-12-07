<?php

namespace Tests\Feature;

use App\Services\PesananService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    private function pesananBayar(float $total = 100000, string $status = 'diterima', string $asal = 'toko'): array
    {
        $karyawan = $this->buatUser('karyawan');
        $id = $this->buatPesanan($this->buatPelanggan(), [
            'status' => $status, 'asal' => $asal, 'dicatat_oleh' => $status === 'menunggu_konfirmasi' ? null : $karyawan->id,
        ], $total);

        return [$karyawan, $id];
    }

    private function sisa(int $pesananId): float
    {
        return (float) (new PesananService())->tagihan($pesananId)->sisa_tagihan;
    }

    public function test_dp_tunai_sesuai_minimal_dicatat_terverifikasi_dan_sisa_berkurang(): void
    {
        [$karyawan, $id] = $this->pesananBayar(100000);
        $minimal = (new PesananService())->minimalDp(100000);

        $this->actingAs($karyawan)->post(route('pesanan.pembayaran.store', $id), ['jenis' => 'dp', 'metode' => 'tunai', 'nominal' => $minimal])
            ->assertSessionHasNoErrors();

        $this->assertSame(100000.0 - $minimal, $this->sisa($id));
        $this->assertDatabaseHas('pembayaran', [
            'pesanan_id' => $id, 'jenis' => 'dp', 'metode' => 'tunai', 'status' => 'terverifikasi',
            'dibuat_oleh' => $karyawan->id, 'diverifikasi_oleh' => $karyawan->id,
        ]);
    }

    public function test_dp_di_bawah_minimal_ditolak(): void
    {
        if (PesananService::DP_MINIMAL_PERSEN <= 0) {
            $this->markTestSkipped('Aturan DP minimal dimatikan.');
        }
        [$karyawan, $id] = $this->pesananBayar(100000);

        $this->actingAs($karyawan)->post(route('pesanan.pembayaran.store', $id), ['jenis' => 'dp', 'metode' => 'tunai', 'nominal' => 1000])
            ->assertSessionHasErrors('nominal');
        $this->assertSame(0, DB::table('pembayaran')->where('pesanan_id', $id)->count());
    }

    public function test_nominal_melebihi_sisa_ditolak(): void
    {
        [$karyawan, $id] = $this->pesananBayar(100000);

        $this->actingAs($karyawan)->post(route('pesanan.pembayaran.store', $id), ['jenis' => 'dp', 'metode' => 'tunai', 'nominal' => 150000])
            ->assertSessionHasErrors('nominal');
    }

    public function test_pelunasan_harus_sama_dengan_sisa(): void
    {
        [$karyawan, $id] = $this->pesananBayar(100000);
        $this->buatPembayaran($id, $karyawan->id, 40000);

        $this->actingAs($karyawan)->post(route('pesanan.pembayaran.store', $id), ['jenis' => 'pelunasan', 'metode' => 'tunai', 'nominal' => 50000])
            ->assertSessionHasErrors('nominal');

        $this->actingAs($karyawan)->post(route('pesanan.pembayaran.store', $id), ['jenis' => 'pelunasan', 'metode' => 'tunai', 'nominal' => 60000])
            ->assertSessionHasNoErrors();
        $this->assertSame(0.0, $this->sisa($id));
    }

    public function test_dp_kedua_ditolak(): void
    {
        [$karyawan, $id] = $this->pesananBayar(100000);
        $this->buatPembayaran($id, $karyawan->id, 30000);

        $this->actingAs($karyawan)->post(route('pesanan.pembayaran.store', $id), ['jenis' => 'dp', 'metode' => 'tunai', 'nominal' => 30000])
            ->assertSessionHasErrors('jenis');
    }

    public function test_pesanan_menunggu_konfirmasi_belum_bisa_dibayar(): void
    {
        [$karyawan, $id] = $this->pesananBayar(100000, 'menunggu_konfirmasi');

        $this->actingAs($karyawan)->post(route('pesanan.pembayaran.store', $id), ['jenis' => 'dp', 'metode' => 'tunai', 'nominal' => 50000])
            ->assertSessionHasErrors('pembayaran');
        $this->assertSame(0, DB::table('pembayaran')->where('pesanan_id', $id)->count());
    }

    public function test_tunai_tidak_boleh_untuk_pesanan_daring(): void
    {
        [$karyawan, $id] = $this->pesananBayar(100000, 'diterima', 'daring');

        $this->actingAs($karyawan)->post(route('pesanan.pembayaran.store', $id), ['jenis' => 'dp', 'metode' => 'tunai', 'nominal' => 50000])
            ->assertSessionHasErrors('metode');
    }

    public function test_transfer_wajib_akun_aktif_yang_sesuai_metode(): void
    {
        [$karyawan, $id] = $this->pesananBayar(100000);
        $transfer = $this->buatAkunPembayaran('transfer');
        $qris = $this->buatAkunPembayaran('qris');
        $mati = $this->buatAkunPembayaran('transfer', ['aktif' => 0]);

        $kirim = fn (array $o) => $this->actingAs($karyawan)->post(
            route('pesanan.pembayaran.store', $id), ['jenis' => 'dp', 'metode' => 'transfer', 'nominal' => 50000] + $o
        );

        $kirim([])->assertSessionHasErrors('akun_pembayaran_id');                              // tanpa akun
        $kirim(['akun_pembayaran_id' => $qris])->assertSessionHasErrors('akun_pembayaran_id'); // akun qris untuk metode transfer
        $kirim(['akun_pembayaran_id' => $mati])->assertSessionHasErrors('akun_pembayaran_id'); // akun nonaktif

        $kirim(['akun_pembayaran_id' => $transfer, 'no_referensi' => 'REF123'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pembayaran', ['pesanan_id' => $id, 'metode' => 'transfer', 'akun_pembayaran_id' => $transfer, 'no_referensi' => 'REF123']);
    }

    public function test_nota_hanya_untuk_staf_atau_pemilik_pesanan_dan_hanya_memuat_pembayaran_terverifikasi(): void
    {
        $userA = $this->buatUser('pelanggan');
        $pelA = $this->buatPelanggan($userA);
        $userB = $this->buatUser('pelanggan');
        $this->buatPelanggan($userB);
        $karyawan = $this->buatUser('karyawan');
        $pesananA = $this->buatPesanan($pelA, ['status' => 'diterima', 'dicatat_oleh' => $karyawan->id], 100000);
        $akun = $this->buatAkunPembayaran();
        $this->buatPembayaran($pesananA, $karyawan->id, 30000);
        $this->buatPembayaran($pesananA, $userA->id, 20000, ['metode' => 'transfer', 'akun_pembayaran_id' => $akun, 'status' => 'menunggu_verifikasi']);

        $res = $this->actingAs($userA)->get(route('pesanan.nota', $pesananA))->assertOk();
        $this->assertCount(1, $res->viewData('pembayaran'));

        $this->actingAs($userB)->get(route('pesanan.nota', $pesananA))->assertForbidden();
        $this->actingAs($karyawan)->get(route('pesanan.nota', $pesananA))->assertOk();
    }
}
