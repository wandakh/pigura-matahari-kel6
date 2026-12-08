<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

// Dashboard pemilik. Semua angka dari view database (v_*) dan tabel pengeluaran; tidak menulis apa pun.
// "Omzet" = pembayaran yang sudah TERVERIFIKASI (pembayaran menunggu verifikasi belum dihitung).
class DashboardController extends Controller
{
    // View: keuangan.dashboard — variabel (nama ini adalah kontrak untuk tahap view):
    //   $omzet7, $omzet30                 koleksi (tanggal, omzet) per hari, dari v_pemasukan_harian (semua metode dijumlah)
    //   $totalOmzet7, $totalOmzet30       angka
    //   $pemasukanPerMetode30             koleksi metode => total (30 hari terakhir; tunai/transfer/qris)
    //   $sisaTagihanTotal                 angka (jumlah sisa tagihan pesanan yang masih berjalan)
    //   $sisaTagihanList                  20 pesanan dengan sisa terbesar (pesanan_id, no_nota, status, total_harga, total_dibayar, sisa_tagihan)
    //   $stokMenipis                      koleksi dari v_stok_menipis (jenis, id, barang, stok, batas_minimum)
    //   $perawatanJatuhTempo              koleksi dari v_pengingat_perawatan (id, tugas, tanggal_berikutnya)
    //   $pengeluaranBulanIni              angka
    //   $pengeluaranPerKategori           koleksi kategori => total (bulan berjalan)
    public function index()
    {
        $hariIni = today();

        $omzetSejak = fn (int $hari) => DB::table('v_pemasukan_harian')
            ->where('tanggal', '>=', $hariIni->copy()->subDays($hari - 1)->toDateString())
            ->selectRaw('tanggal, SUM(pemasukan) as omzet')
            ->groupBy('tanggal')->orderBy('tanggal')->get();

        $omzet7 = $omzetSejak(7);
        $omzet30 = $omzetSejak(30);

        // pesanan yang masih berjalan: belum dibatalkan dan sudah dikonfirmasi
        $tagihan = DB::table('v_pesanan_tagihan')
            ->where('sisa_tagihan', '>', 0)
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi']);

        $pengeluaranBulan = DB::table('pengeluaran')
            ->whereYear('tanggal', $hariIni->year)->whereMonth('tanggal', $hariIni->month);

        return view('keuangan.dashboard', [
            'omzet7'                 => $omzet7,
            'omzet30'                => $omzet30,
            'totalOmzet7'            => (float) $omzet7->sum('omzet'),
            'totalOmzet30'           => (float) $omzet30->sum('omzet'),
            'pemasukanPerMetode30'   => DB::table('v_pemasukan_harian')
                ->where('tanggal', '>=', $hariIni->copy()->subDays(29)->toDateString())
                ->selectRaw('metode, SUM(pemasukan) as total')->groupBy('metode')->pluck('total', 'metode'),
            'sisaTagihanTotal'       => (float) (clone $tagihan)->sum('sisa_tagihan'),
            'sisaTagihanList'        => (clone $tagihan)->orderByDesc('sisa_tagihan')->limit(20)->get(),
            'stokMenipis'            => DB::table('v_stok_menipis')->orderBy('jenis')->orderBy('barang')->get(),
            'perawatanJatuhTempo'    => DB::table('v_pengingat_perawatan')->orderBy('tanggal_berikutnya')->get(),
            'pengeluaranBulanIni'    => (float) (clone $pengeluaranBulan)->sum('nominal'),
            'pengeluaranPerKategori' => (clone $pengeluaranBulan)->selectRaw('kategori, SUM(nominal) as total')
                ->groupBy('kategori')->pluck('total', 'kategori'),
        ]);
    }
}
