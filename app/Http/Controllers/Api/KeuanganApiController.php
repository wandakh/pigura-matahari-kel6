<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Pengeluaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KeuanganApiController extends Controller
{
    use ApiResponse;

    public function dashboard(): JsonResponse
    {
        $hariIni = today();
        $tanggalHariIni = $hariIni->toDateString();
        $awalMinggu = $hariIni->copy()->subDays(6)->toDateString();
        $bulanIni = $hariIni->format('Y-m');

        $omzet7 = DB::table('v_pemasukan_harian')
            ->where('tanggal', '>=', $hariIni->copy()->subDays(6)->toDateString())
            ->selectRaw('tanggal, SUM(pemasukan) as omzet')
            ->groupBy('tanggal')->orderBy('tanggal')->get();

        $omzet30 = DB::table('v_pemasukan_harian')
            ->where('tanggal', '>=', $hariIni->copy()->subDays(29)->toDateString())
            ->selectRaw('tanggal, SUM(pemasukan) as omzet')
            ->groupBy('tanggal')->orderBy('tanggal')->get();

        $harian = DB::table('v_laporan_harian')->where('tanggal', $tanggalHariIni)->first();
        $mingguan = DB::table('v_laporan_harian')
            ->whereBetween('tanggal', [$awalMinggu, $tanggalHariIni])
            ->selectRaw('COALESCE(SUM(pemasukan), 0) AS pemasukan, COALESCE(SUM(pengeluaran), 0) AS pengeluaran, COALESCE(SUM(selisih), 0) AS selisih')
            ->first();
        $bulanan = DB::table('v_laporan_bulanan')->where('bulan', $bulanIni)->first();

        $sisaTagihanTotal = (float) DB::table('v_pesanan_tagihan')
            ->where('sisa_tagihan', '>', 0)
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])
            ->sum('sisa_tagihan');

        return $this->sukses([
            'ringkasan' => [
                'harian' => [
                    'tanggal'     => $tanggalHariIni,
                    'pemasukan'   => (float) ($harian->pemasukan ?? 0),
                    'pengeluaran' => (float) ($harian->pengeluaran ?? 0),
                    'selisih'     => (float) ($harian->selisih ?? 0),
                ],
                'mingguan' => [
                    'rentang'     => $awalMinggu . ' s/d ' . $tanggalHariIni,
                    'pemasukan'   => (float) ($mingguan->pemasukan ?? 0),
                    'pengeluaran' => (float) ($mingguan->pengeluaran ?? 0),
                    'selisih'     => (float) ($mingguan->selisih ?? 0),
                ],
                'bulanan' => [
                    'bulan'       => $bulanIni,
                    'pemasukan'   => (float) ($bulanan->pemasukan ?? 0),
                    'pengeluaran' => (float) ($bulanan->pengeluaran ?? 0),
                    'selisih'     => (float) ($bulanan->selisih ?? 0),
                ],
            ],
            'total_omzet_7_hari'    => (float) $omzet7->sum('omzet'),
            'total_omzet_30_hari'   => (float) $omzet30->sum('omzet'),
            'sisa_tagihan_total'    => $sisaTagihanTotal,
            'antrean'               => [
                'menunggu_konfirmasi' => DB::table('pesanan')->where('status', 'menunggu_konfirmasi')->count(),
                'menunggu_verifikasi' => DB::table('pembayaran')->where('status', 'menunggu_verifikasi')->count(),
                'sedang_dikerjakan'   => DB::table('pesanan')->whereIn('status', ['diterima', 'dikerjakan'])->count(),
            ],
            'stok_menipis'          => DB::table('v_stok_menipis')->orderBy('jenis')->orderBy('barang')->get(),
            'perawatan_jatuh_tempo' => DB::table('v_pengingat_perawatan')->orderBy('tanggal_berikutnya')->get(),
        ], 'Ringkasan dashboard keuangan berhasil diambil.');
    }

    public function pengeluaranIndex(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'kategori' => ['nullable', 'in:bahan_baku,gaji,operasional,perawatan,lainnya'],
            'dari'     => ['nullable', 'date'],
            'sampai'   => ['nullable', 'date'],
        ]);

        $daftar = Pengeluaran::with(['pencatat:id,nama', 'karyawan:id,nama'])
            ->when($filter['kategori'] ?? null, fn ($q, $k) => $q->where('kategori', $k))
            ->when($filter['dari'] ?? null, fn ($q, $d) => $q->whereDate('tanggal', '>=', $d))
            ->when($filter['sampai'] ?? null, fn ($q, $d) => $q->whereDate('tanggal', '<=', $d))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15);

        return $this->sukses($daftar, 'Daftar pengeluaran berhasil diambil.');
    }

    public function pengeluaranStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kategori'    => ['required', 'in:bahan_baku,gaji,operasional,perawatan,lainnya'],
            'tanggal'     => ['required', 'date'],
            'nominal'     => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'keterangan'  => ['nullable', 'string', 'max:500'],
            'karyawan_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $pengeluaran = new Pengeluaran();
        $pengeluaran->forceFill([
            'dicatat_oleh' => $request->user()->id,
            'karyawan_id'  => $data['kategori'] === 'gaji' ? ($data['karyawan_id'] ?? null) : null,
            'kategori'     => $data['kategori'],
            'tanggal'      => $data['tanggal'],
            'nominal'      => $data['nominal'],
            'keterangan'   => $data['keterangan'] ?? null,
        ])->save();

        return $this->sukses($pengeluaran->fresh(['pencatat:id,nama', 'karyawan:id,nama']), 'Pengeluaran berhasil dicatat.', 201);
    }

    public function laporan(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $dari = $filter['dari'] ?? today()->startOfMonth()->toDateString();
        $sampai = $filter['sampai'] ?? today()->toDateString();

        $harian = DB::table('v_laporan_harian')
            ->whereBetween('tanggal', [$dari, $sampai])
            ->orderByDesc('tanggal')
            ->get();

        $bulanan = DB::table('v_laporan_bulanan')
            ->orderByDesc('bulan')
            ->limit(12)
            ->get();

        return $this->sukses([
            'rentang' => ['dari' => $dari, 'sampai' => $sampai],
            'harian'  => $harian,
            'bulanan' => $bulanan,
        ], 'Laporan keuangan berhasil diambil.');
    }
}
