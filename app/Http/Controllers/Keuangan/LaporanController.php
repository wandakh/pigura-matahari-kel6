<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Laporan keuangan: pemasukan (pembayaran terverifikasi) dikurangi pengeluaran pada periode tertentu.
// Sumber: view v_laporan_harian (sudah menggabungkan pemasukan & pengeluaran per tanggal).
class LaporanController extends Controller
{
    // View: keuangan.laporan — variabel (kontrak untuk tahap view):
    //   $dari, $sampai ('YYYY-MM-DD'), $per ('hari' | 'minggu' | 'bulan')
    //   $totalOmzet, $totalPengeluaran, $selisih      angka
    //   $perKategori                                  kategori => total pengeluaran
    //   $pemasukanPerMetode                           metode => total pemasukan (tunai/transfer/qris)
    //   $rekap                                        koleksi [periode, omzet, pengeluaran, selisih] urut periode
    public function index(Request $request)
    {
        $aturanSampai = ['nullable', 'date'];
        if ($request->filled('dari')) {
            $aturanSampai[] = 'after_or_equal:dari';
        }

        $data = $request->validate([
            'dari'   => ['nullable', 'date'],
            'sampai' => $aturanSampai,
            'per'    => ['nullable', 'in:hari,minggu,bulan'],
        ]);

        $dari = $data['dari'] ?? now()->startOfMonth()->toDateString();
        $sampai = $data['sampai'] ?? today()->toDateString();
        $per = $data['per'] ?? 'hari';

        $harian = DB::table('v_laporan_harian')->whereBetween('tanggal', [$dari, $sampai]);

        $totalOmzet = (float) (clone $harian)->sum('pemasukan');
        $totalPengeluaran = (float) (clone $harian)->sum('pengeluaran');

        $format = match ($per) {
            'bulan'  => '%Y-%m',
            'minggu' => '%x-W%v',
            default  => '%Y-%m-%d',
        };
        $rekap = (clone $harian)
            ->selectRaw('DATE_FORMAT(tanggal, ?) as periode, SUM(pemasukan) as omzet, SUM(pengeluaran) as pengeluaran', [$format])
            ->groupBy('periode')->orderBy('periode')->get()
            ->map(fn ($r) => [
                'periode'     => $r->periode,
                'omzet'       => (float) $r->omzet,
                'pengeluaran' => (float) $r->pengeluaran,
                'selisih'     => (float) $r->omzet - (float) $r->pengeluaran,
            ]);

        return view('keuangan.laporan', [
            'dari'               => $dari,
            'sampai'             => $sampai,
            'per'                => $per,
            'totalOmzet'         => $totalOmzet,
            'totalPengeluaran'   => $totalPengeluaran,
            'selisih'            => $totalOmzet - $totalPengeluaran,
            'perKategori'        => DB::table('pengeluaran')->whereBetween('tanggal', [$dari, $sampai])
                ->selectRaw('kategori, SUM(nominal) as total')->groupBy('kategori')->pluck('total', 'kategori'),
            'pemasukanPerMetode' => DB::table('v_pemasukan_harian')->whereBetween('tanggal', [$dari, $sampai])
                ->selectRaw('metode, SUM(pemasukan) as total')->groupBy('metode')->pluck('total', 'metode'),
            'rekap'              => $rekap,
        ]);
    }
}
