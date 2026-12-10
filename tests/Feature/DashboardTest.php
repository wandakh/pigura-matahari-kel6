<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    public function test_hanya_pemilik(): void
    {
        $this->actingAs($this->buatUser('karyawan'))->get(route('keuangan.dashboard'))->assertForbidden();
        $this->actingAs($this->buatUser('pemilik'))->get(route('keuangan.dashboard'))->assertOk();
    }

    public function test_omzet_hanya_menghitung_pembayaran_terverifikasi_dalam_rentang(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $karyawan = $this->buatUser('karyawan');
        $pesanan = $this->buatPesanan($this->buatPelanggan(), ['status' => 'diterima', 'dicatat_oleh' => $karyawan->id], 900000);

        $bayar = fn (int $hariLalu, int $nominal, array $o = []) => $this->buatPembayaran($pesanan, $karyawan->id, $nominal, $o + [
            'tanggal' => now()->subDays($hariLalu)->setTime(10, 0),
        ]);

        $sebelum7 = (float) DB::table('v_pemasukan_harian')->where('tanggal', '>=', today()->subDays(6)->toDateString())->sum('pemasukan');
        $sebelum30 = (float) DB::table('v_pemasukan_harian')->where('tanggal', '>=', today()->subDays(29)->toDateString())->sum('pemasukan');

        $bayar(0, 100000);   // hari ini
        $bayar(3, 200000);   // 3 hari lalu
        $bayar(20, 400000);  // di luar 7 hari, di dalam 30 hari
        // menunggu verifikasi: belum boleh dihitung sebagai omzet
        $akun = $this->buatAkunPembayaran();
        $bayar(1, 50000, ['metode' => 'transfer', 'akun_pembayaran_id' => $akun, 'status' => 'menunggu_verifikasi', 'dibuat_oleh' => $pemilik->id]);

        $res = $this->actingAs($pemilik)->get(route('keuangan.dashboard'))->assertOk();

        $this->assertSame($sebelum7 + 300000.0, $res->viewData('totalOmzet7'));
        $this->assertSame($sebelum30 + 700000.0, $res->viewData('totalOmzet30'));
    }

    public function test_sisa_tagihan_hanya_pesanan_berjalan_yang_belum_lunas(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $karyawan = $this->buatUser('karyawan');
        $pelanggan = $this->buatPelanggan();
        $diterima = ['dicatat_oleh' => $karyawan->id, 'status' => 'diterima'];

        $terbesar = (float) (DB::table('v_pesanan_tagihan')
            ->where('sisa_tagihan', '>', 0)
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])
            ->max('sisa_tagihan') ?? 0);
        $nominalTerbesar = max(100000.0, $terbesar + 100000.0);

        $belumLunas = $this->buatPesanan($pelanggan, $diterima, $nominalTerbesar);
        $lunas = $this->buatPesanan($pelanggan, $diterima, $nominalTerbesar);
        $this->buatPembayaran($lunas, $karyawan->id, $nominalTerbesar, ['jenis' => 'pelunasan']);
        $batal = $this->buatPesanan($pelanggan, ['status' => 'dibatalkan'], $nominalTerbesar);
        $menunggu = $this->buatPesanan($pelanggan, ['status' => 'menunggu_konfirmasi'], $nominalTerbesar);

        $res = $this->actingAs($pemilik)->get(route('keuangan.dashboard'))->assertOk();
        $ids = $res->viewData('sisaTagihanList')->pluck('pesanan_id');

        $this->assertTrue($ids->contains($belumLunas));
        $this->assertFalse($ids->contains($lunas));
        $this->assertFalse($ids->contains($batal));
        $this->assertFalse($ids->contains($menunggu));
    }

    public function test_stok_menipis_perawatan_dan_pengeluaran_bulan_ini(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $bahan = DB::table('bahan_baku')->insertGetId(['nama' => 'Tipis ' . uniqid(), 'satuan' => 'boks', 'stok' => 0, 'batas_minimum' => 5]);
        $jadwal = DB::table('jadwal_perawatan')->insertGetId([
            'tugas' => 'Jatuh tempo ' . substr(uniqid(), -8), 'interval_hari' => 7, 'tanggal_berikutnya' => today()->subDay()->toDateString(), 'aktif' => 1,
        ]);

        $sebelum = (float) DB::table('pengeluaran')->whereYear('tanggal', today()->year)->whereMonth('tanggal', today()->month)->sum('nominal');
        DB::table('pengeluaran')->insert([
            'dicatat_oleh' => $pemilik->id, 'kategori' => 'operasional', 'tanggal' => today()->toDateString(), 'nominal' => 250000,
        ]);

        $res = $this->actingAs($pemilik)->get(route('keuangan.dashboard'))->assertOk();

        $this->assertTrue($res->viewData('stokMenipis')->where('jenis', 'bahan_baku')->pluck('id')->contains($bahan));
        $this->assertTrue($res->viewData('perawatanJatuhTempo')->pluck('id')->contains($jadwal));
        $this->assertSame($sebelum + 250000.0, $res->viewData('pengeluaranBulanIni'));
    }

    public function test_ringkasan_metode_hari_ini_top_pelanggan_dan_antrean(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $karyawan = $this->buatUser('karyawan');
        $pelangganLoyal = $this->buatPelanggan(null, 'Pelanggan Loyal');

        $sebelumHarian = (float) (DB::table('v_laporan_harian')->where('tanggal', today()->toDateString())->value('pemasukan') ?? 0);
        $sebelumTunai = (float) (DB::table('v_pemasukan_harian')->where('tanggal', today()->toDateString())->where('metode', 'tunai')->value('pemasukan') ?? 0);
        $sebelumAntreanKonfirmasi = DB::table('pesanan')->where('status', 'menunggu_konfirmasi')->count();
        $sebelumAntreanVerifikasi = DB::table('pembayaran')->where('status', 'menunggu_verifikasi')->count();
        $sebelumAntreanDikerjakan = DB::table('pesanan')->whereIn('status', ['diterima', 'dikerjakan'])->count();
        $maxPesanan = (int) (DB::table('pesanan')->where('status', '<>', 'dibatalkan')
            ->selectRaw('COUNT(*) as jumlah')->groupBy('pelanggan_id')->orderByDesc('jumlah')->value('jumlah') ?? 0);

        $jumlahPesananLoyal = $maxPesanan + 1;
        $pesananPertama = null;
        for ($i = 0; $i < $jumlahPesananLoyal; $i++) {
            $id = $this->buatPesanan($pelangganLoyal, ['status' => 'diterima', 'dicatat_oleh' => $karyawan->id], 150000);
            $pesananPertama ??= $id;
        }

        $this->buatPembayaran($pesananPertama, $karyawan->id, 150000, [
            'jenis'   => 'pelunasan',
            'metode'  => 'tunai',
            'status'  => 'terverifikasi',
            'tanggal' => now(),
        ]);

        // Tambah data antrean
        $this->buatPesanan($pelangganLoyal, ['status' => 'menunggu_konfirmasi'], 50000);
        $akun = $this->buatAkunPembayaran();
        $this->buatPembayaran($pesananPertama, $pemilik->id, 25000, [
            'metode'             => 'transfer',
            'akun_pembayaran_id' => $akun,
            'status'             => 'menunggu_verifikasi',
            'tanggal'            => now(),
        ]);

        $res = $this->actingAs($pemilik)->get(route('keuangan.dashboard'))->assertOk();

        $ringkasan = $res->viewData('ringkasan');
        $this->assertSame($sebelumHarian + 150000.0, $ringkasan['harian']['pemasukan']);
        $this->assertGreaterThanOrEqual(150000.0, $ringkasan['mingguan']['pemasukan']);
        $this->assertGreaterThanOrEqual(150000.0, $ringkasan['bulanan']['pemasukan']);

        $this->assertSame($sebelumTunai + 150000.0, $res->viewData('metodeHariIni')['tunai']);
        $this->assertTrue($res->viewData('topPelanggan')->contains('id', $pelangganLoyal));

        $antrean = $res->viewData('antrean');
        $this->assertSame($sebelumAntreanKonfirmasi + 1, $antrean['menunggu_konfirmasi']);
        $this->assertSame($sebelumAntreanVerifikasi + 1, $antrean['menunggu_verifikasi']);
        $this->assertSame($sebelumAntreanDikerjakan + $jumlahPesananLoyal, $antrean['sedang_dikerjakan']);
    }
}
