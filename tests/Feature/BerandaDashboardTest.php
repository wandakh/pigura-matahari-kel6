<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class BerandaDashboardTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    public function test_dashboard_pelanggan_menampilkan_progres_pesanan_langsung(): void
    {
        $user = $this->buatUser('pelanggan');
        $pelangganId = $this->buatPelanggan($user, 'Pelanggan Uji');
        $karyawan = $this->buatUser('karyawan');
        $pesananId = $this->buatPesanan($pelangganId, [
            'asal'         => 'daring',
            'status'       => 'dikerjakan',
            'dicatat_oleh' => $karyawan->id,
        ], 120000);
        $noNota = DB::table('pesanan')->where('id', $pesananId)->value('no_nota');

        $pemilik = $this->buatUser('pemilik');
        $judulPromo = 'Promo Dashboard ' . substr(uniqid(), -5);
        DB::table('promosi')->insert([
            'dibuat_oleh'    => $pemilik->id,
            'judul'          => $judulPromo,
            'jenis_potongan' => 'persen',
            'nilai_potongan' => 15,
            'berlaku_untuk'  => 'semua',
            'aktif'          => 1,
        ]);

        $this->actingAs($user)
            ->get(route('beranda'))
            ->assertOk()
            ->assertSee('Promo Aktif Hari Ini')
            ->assertSee($judulPromo)
            ->assertSee('Diskon 15%')
            ->assertSee('Gunakan Promo')
            ->assertSee('Progres Pesanan Anda')
            ->assertSee($noNota)
            ->assertSee('Sedang Dikerjakan')
            ->assertSee('Bayar Sekarang');
    }

    public function test_dashboard_karyawan_menampilkan_antrean_verifikasi_dan_stok_menipis(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $pelangganId = $this->buatPelanggan();
        $pesananBaru = $this->buatPesanan($pelangganId, ['status' => 'menunggu_konfirmasi'], 90000);
        $noNotaBaru = DB::table('pesanan')->where('id', $pesananBaru)->value('no_nota');
        $namaBahan = 'Kaca Tipis ' . substr(uniqid(), -6);
        DB::table('bahan_baku')->insert([
            'nama' => $namaBahan, 'satuan' => 'lembar', 'stok' => 0, 'batas_minimum' => 5,
        ]);

        $this->actingAs($karyawan)
            ->get(route('beranda'))
            ->assertOk()
            ->assertSee('Pesanan Masuk')
            ->assertSee($noNotaBaru)
            ->assertSee('Verifikasi Pembayaran')
            ->assertSee('Stok Menipis')
            ->assertSee($namaBahan);
    }

    public function test_dashboard_pemilik_fokus_omzet_rekapan_dan_menu_ringkas(): void
    {
        $pemilik = $this->buatUser('pemilik');

        $this->actingAs($pemilik)
            ->get(route('beranda'))
            ->assertOk()
            ->assertSee('Omzet 30 Hari Terakhir')
            ->assertSee('Rekapan Harian')
            ->assertSee('Rekapan Mingguan')
            ->assertSee('Rekapan Bulanan')
            ->assertSee('Pantauan Operasional (Menu Ringkas)');
    }
}
