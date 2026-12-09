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
    //   $ringkasan                        array harian, mingguan (7 hari), bulanan (pemasukan, pengeluaran, selisih)
    //   $metodeHariIni                    array tunai/transfer/qris untuk pemasukan terverifikasi hari ini
    //   $topPelanggan                     5 pelanggan dengan pesanan terbanyak (tidak termasuk dibatalkan)
    //   $antrean                          array menunggu_konfirmasi, menunggu_verifikasi, sedang_dikerjakan
    public function index()
    {
        $hariIni = today();
        $tanggalHariIni = $hariIni->toDateString();
        $awalMinggu = $hariIni->copy()->subDays(6)->toDateString();
        $bulanIni = $hariIni->format('Y-m');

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

        $harian = DB::table('v_laporan_harian')->where('tanggal', $tanggalHariIni)->first();
        $mingguan = DB::table('v_laporan_harian')
            ->whereBetween('tanggal', [$awalMinggu, $tanggalHariIni])
            ->selectRaw('COALESCE(SUM(pemasukan), 0) AS pemasukan, COALESCE(SUM(pengeluaran), 0) AS pengeluaran, COALESCE(SUM(selisih), 0) AS selisih')
            ->first();
        $bulanan = DB::table('v_laporan_bulanan')->where('bulan', $bulanIni)->first();

        $ringkasan = [
            'harian' => [
                'pemasukan'   => (float) ($harian->pemasukan ?? 0),
                'pengeluaran' => (float) ($harian->pengeluaran ?? 0),
                'selisih'     => (float) ($harian->selisih ?? 0),
            ],
            'mingguan' => [
                'pemasukan'   => (float) ($mingguan->pemasukan ?? 0),
                'pengeluaran' => (float) ($mingguan->pengeluaran ?? 0),
                'selisih'     => (float) ($mingguan->selisih ?? 0),
                'rentang'     => $awalMinggu . ' s/d ' . $tanggalHariIni,
            ],
            'bulanan' => [
                'pemasukan'   => (float) ($bulanan->pemasukan ?? 0),
                'pengeluaran' => (float) ($bulanan->pengeluaran ?? 0),
                'selisih'     => (float) ($bulanan->selisih ?? 0),
                'bulan'       => $bulanIni,
            ],
        ];

        $metodeMap = DB::table('v_pemasukan_harian')
            ->where('tanggal', $tanggalHariIni)
            ->pluck('pemasukan', 'metode');

        $metodeHariIni = [
            'tunai'    => (float) ($metodeMap['tunai'] ?? 0),
            'transfer' => (float) ($metodeMap['transfer'] ?? 0),
            'qris'     => (float) ($metodeMap['qris'] ?? 0),
        ];

        $topPelanggan = DB::table('pesanan AS p')
            ->join('pelanggan AS pl', 'pl.id', '=', 'p.pelanggan_id')
            ->leftJoin('v_pesanan_tagihan AS t', 't.pesanan_id', '=', 'p.id')
            ->where('p.status', '<>', 'dibatalkan')
            ->groupBy('pl.id', 'pl.nama', 'pl.jenis', 'pl.no_hp')
            ->selectRaw('pl.id, pl.nama, pl.jenis, pl.no_hp, COUNT(p.id) AS total_pesanan, COALESCE(SUM(t.total_dibayar), 0) AS total_belanja')
            ->orderByDesc('total_pesanan')
            ->orderByDesc('total_belanja')
            ->limit(5)
            ->get();

        $antrean = [
            'menunggu_konfirmasi' => DB::table('pesanan')->where('status', 'menunggu_konfirmasi')->count(),
            'menunggu_verifikasi' => DB::table('pembayaran')->where('status', 'menunggu_verifikasi')->count(),
            'sedang_dikerjakan'   => DB::table('pesanan')->whereIn('status', ['diterima', 'dikerjakan'])->count(),
        ];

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
            'ringkasan'              => $ringkasan,
            'metodeHariIni'          => $metodeHariIni,
            'topPelanggan'           => $topPelanggan,
            'antrean'                => $antrean,
        ]);
    }
}
