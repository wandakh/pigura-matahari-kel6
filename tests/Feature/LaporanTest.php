<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    /** Data pada tahun 2020 supaya tidak tercampur data lain. */
    private function siapkanData(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $karyawan = $this->buatUser('karyawan');
        $pesanan = $this->buatPesanan($this->buatPelanggan(), ['status' => 'diterima', 'dicatat_oleh' => $karyawan->id], 9999999);

        foreach ([['2020-03-05', 100000], ['2020-03-20', 50000], ['2020-04-02', 200000]] as [$tgl, $nominal]) {
            $this->buatPembayaran($pesanan, $karyawan->id, $nominal, ['tanggal' => $tgl . ' 10:00:00']);
        }
        // belum diverifikasi: tidak boleh masuk laporan
        $akun = $this->buatAkunPembayaran();
        $this->buatPembayaran($pesanan, $pemilik->id, 777000, [
            'metode' => 'transfer', 'akun_pembayaran_id' => $akun, 'status' => 'menunggu_verifikasi', 'tanggal' => '2020-03-07 10:00:00',
        ]);

        foreach ([['2020-03-10', 'perawatan', 70000], ['2020-04-15', 'bahan', 30000]] as [$tgl, $kategori, $nominal]) {
            DB::table('pengeluaran')->insert([
                'dicatat_oleh' => $pemilik->id, 'kategori' => $kategori, 'tanggal' => $tgl, 'nominal' => $nominal,
            ]);
        }
    }

    public function test_hanya_pemilik(): void
    {
        $this->actingAs($this->buatUser('karyawan'))->get(route('keuangan.laporan'))->assertForbidden();
    }

    public function test_total_omzet_pengeluaran_dan_selisih_dicocokkan_dengan_hitungan_manual(): void
    {
        $this->siapkanData();

        $res = $this->actingAs($this->buatUser('pemilik'))
            ->get(route('keuangan.laporan', ['dari' => '2020-03-01', 'sampai' => '2020-03-31']))->assertOk();

        $this->assertSame(150000.0, $res->viewData('totalOmzet'));
        $this->assertSame(70000.0, $res->viewData('totalPengeluaran'));
        $this->assertSame(80000.0, $res->viewData('selisih'));
        $this->assertEquals(['perawatan' => 70000], $res->viewData('perKategori')->map(fn ($v) => (float) $v)->all());
        $this->assertEquals(['tunai' => 150000], $res->viewData('pemasukanPerMetode')->map(fn ($v) => (float) $v)->all());
    }

    public function test_rekap_per_bulan_menggabungkan_omzet_dan_pengeluaran(): void
    {
        $this->siapkanData();

        $res = $this->actingAs($this->buatUser('pemilik'))
            ->get(route('keuangan.laporan', ['dari' => '2020-03-01', 'sampai' => '2020-04-30', 'per' => 'bulan']))->assertOk();

        $rekap = $res->viewData('rekap')->keyBy('periode');
        $this->assertCount(2, $rekap);
        $this->assertSame(150000.0, $rekap['2020-03']['omzet']);
        $this->assertSame(70000.0, $rekap['2020-03']['pengeluaran']);
        $this->assertSame(170000.0, $rekap['2020-04']['selisih']); // 200000 - 30000
    }

    public function test_rekap_per_hari_memuat_tanggal_yang_hanya_punya_pengeluaran(): void
    {
        $this->siapkanData();

        $res = $this->actingAs($this->buatUser('pemilik'))
            ->get(route('keuangan.laporan', ['dari' => '2020-03-01', 'sampai' => '2020-03-31', 'per' => 'hari']))->assertOk();

        $periode = $res->viewData('rekap')->pluck('periode')->all();
        $this->assertSame(['2020-03-05', '2020-03-10', '2020-03-20'], $periode);
    }

    public function test_rekap_per_minggu_menggabungkan_omzet_dan_pengeluaran(): void
    {
        $this->siapkanData();

        $res = $this->actingAs($this->buatUser('pemilik'))
            ->get(route('keuangan.laporan', ['dari' => '2020-03-01', 'sampai' => '2020-03-31', 'per' => 'minggu']))->assertOk();

        $rekap = $res->viewData('rekap')->keyBy('periode');
        $this->assertSame(['2020-W10', '2020-W11', '2020-W12'], $rekap->keys()->all());
        $this->assertSame(100000.0, $rekap['2020-W10']['omzet']);
        $this->assertSame(70000.0, $rekap['2020-W11']['pengeluaran']);
        $this->assertSame(-70000.0, $rekap['2020-W11']['selisih']);
        $this->assertSame(50000.0, $rekap['2020-W12']['omzet']);
    }

    public function test_tanggal_sampai_tidak_boleh_sebelum_dari(): void
    {
        $this->actingAs($this->buatUser('pemilik'))
            ->get(route('keuangan.laporan', ['dari' => '2020-04-01', 'sampai' => '2020-03-01']))
            ->assertSessionHasErrors('sampai');
    }

    public function test_tanpa_parameter_memakai_bulan_berjalan(): void
    {
        $res = $this->actingAs($this->buatUser('pemilik'))->get(route('keuangan.laporan'))->assertOk();

        $this->assertSame(now()->startOfMonth()->toDateString(), $res->viewData('dari'));
        $this->assertSame(today()->toDateString(), $res->viewData('sampai'));
        $this->assertSame('hari', $res->viewData('per'));
    }

    public function test_filter_sampai_saja_tanpa_dari_tetap_valid(): void
    {
        $res = $this->actingAs($this->buatUser('pemilik'))
            ->get(route('keuangan.laporan', ['sampai' => '2020-03-31']))
            ->assertOk();

        $this->assertSame('2020-03-31', $res->viewData('sampai'));
    }
}
