<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Promosi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        $kandidat = match ($user->role) {
            'pemilik' => [
                'Dashboard'             => 'keuangan.dashboard',
                'Laporan keuangan'      => 'keuangan.laporan',
                'Pengeluaran'           => 'keuangan.pengeluaran.index',
                'Jadwal perawatan'      => 'keuangan.jadwal-perawatan.index',
                'Pesanan'               => 'pesanan.pesanan.index',
                'Antrean konfirmasi'    => 'pesanan.antrean.index',
                'Verifikasi pembayaran' => 'pesanan.verifikasi.index',
                'Akun pembayaran'       => 'pesanan.akun-pembayaran.index',
                'Purchase order'        => 'stok.purchase-order.index',
                'Penerimaan barang'     => 'stok.penerimaan.index',
                'Stok pigura standar'   => 'stok.pigura-standar.index',
                'Bahan baku'            => 'stok.bahan-baku.index',
                'Distributor'           => 'stok.distributor.index',
                'Penyesuaian stok'      => 'stok.penyesuaian.create',
                'Stok menipis'          => 'stok.menipis',
                'Katalog model'         => 'crm.model-pigura.index',
                'Pelanggan'             => 'crm.pelanggan.index',
                'Sumber info'           => 'crm.sumber-info.index',
                'Promosi'               => 'crm.promosi.index',
                'Akun karyawan'         => 'crm.akun-karyawan.index',
            ],
            'karyawan' => [
                'Pesanan'               => 'pesanan.pesanan.index',
                'Catat pesanan toko'    => 'pesanan.pesanan.create',
                'Antrean konfirmasi'    => 'pesanan.antrean.index',
                'Verifikasi pembayaran' => 'pesanan.verifikasi.index',
                'Penerimaan barang'     => 'stok.penerimaan.index',
                'Penyesuaian stok'      => 'stok.penyesuaian.create',
                'Stok menipis'          => 'stok.menipis',
                'Perawatan jatuh tempo' => 'keuangan.perawatan.index',
                'Katalog'               => 'crm.katalog',
                'Promosi aktif'         => 'crm.promosi-aktif',
                'Pelanggan'             => 'crm.pelanggan.index',
            ],
            default => [
                'Pesan sekarang' => 'pesanan.saya.create',
                'Pesanan saya'   => 'pesanan.saya.index',
                'Katalog'        => 'crm.katalog',
                'Promosi aktif'  => 'crm.promosi-aktif',
                'Profil saya'    => 'crm.profil.edit',
            ],
        };

        // Filter hanya route yang sudah terdaftar agar modul yang belum aktif tidak menghasilkan tautan rusak.
        $menu = collect($kandidat)
            ->filter(fn (string $route): bool => Route::has($route))
            ->map(fn (string $route, string $label): array => ['label' => $label, 'url' => route($route)])
            ->values();

        $dashboard = match ($user->role) {
            'pemilik'  => $this->dataPemilik(),
            'karyawan' => $this->dataKaryawan(),
            default    => $this->dataPelanggan($user->id),
        };

        return view('beranda', compact('user', 'menu', 'dashboard'));
    }

    /** Data eksekutif Pemilik: fokus omzet, rekapan harian/mingguan/bulanan, sisa tagihan, dan counter ringkas. */
    private function dataPemilik(): array
    {
        $hariIni = today();
        $tanggalHariIni = $hariIni->toDateString();
        $awalMinggu = $hariIni->copy()->subDays(6)->toDateString();
        $bulanIni = $hariIni->format('Y-m');

        $omzet7 = DB::table('v_pemasukan_harian')
            ->where('tanggal', '>=', $awalMinggu)
            ->selectRaw('tanggal, SUM(pemasukan) as omzet')
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get();

        $omzet30 = DB::table('v_pemasukan_harian')
            ->where('tanggal', '>=', $hariIni->copy()->subDays(29)->toDateString())
            ->selectRaw('tanggal, SUM(pemasukan) as omzet')
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get();

        $totalOmzet30 = (float) $omzet30->sum('omzet');

        $pemasukanPerMetode30 = DB::table('v_pemasukan_harian')
            ->where('tanggal', '>=', $hariIni->copy()->subDays(29)->toDateString())
            ->selectRaw('metode, SUM(pemasukan) as total')
            ->groupBy('metode')
            ->pluck('total', 'metode');

        $metodeHariIniMap = DB::table('v_pemasukan_harian')
            ->where('tanggal', $tanggalHariIni)
            ->pluck('pemasukan', 'metode');

        $harian = DB::table('v_laporan_harian')->where('tanggal', $tanggalHariIni)->first();
        $mingguan = DB::table('v_laporan_harian')
            ->whereBetween('tanggal', [$awalMinggu, $tanggalHariIni])
            ->selectRaw('COALESCE(SUM(pemasukan), 0) AS pemasukan, COALESCE(SUM(pengeluaran), 0) AS pengeluaran, COALESCE(SUM(selisih), 0) AS selisih')
            ->first();
        $bulanan = DB::table('v_laporan_bulanan')->where('bulan', $bulanIni)->first();

        $tagihanQuery = DB::table('v_pesanan_tagihan')
            ->where('sisa_tagihan', '>', 0)
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi']);

        $pengeluaranBulanIni = (float) DB::table('pengeluaran')
            ->whereYear('tanggal', $hariIni->year)
            ->whereMonth('tanggal', $hariIni->month)
            ->sum('nominal');

        return [
            'omzet7'               => $omzet7,
            'omzet30'              => $omzet30,
            'totalOmzet7'          => (float) $omzet7->sum('omzet'),
            'totalOmzet30'         => $totalOmzet30,
            'pemasukanPerMetode30' => $pemasukanPerMetode30,
            'metodeHariIni'        => [
                'tunai'    => (float) ($metodeHariIniMap['tunai'] ?? 0),
                'transfer' => (float) ($metodeHariIniMap['transfer'] ?? 0),
                'qris'     => (float) ($metodeHariIniMap['qris'] ?? 0),
            ],
            'ringkasan' => [
                'harian' => [
                    'pemasukan'   => (float) ($harian->pemasukan ?? 0),
                    'pengeluaran' => (float) ($harian->pengeluaran ?? 0),
                    'selisih'     => (float) ($harian->selisih ?? 0),
                    'label'       => $hariIni->locale('id')->translatedFormat('d M Y'),
                ],
                'mingguan' => [
                    'pemasukan'   => (float) ($mingguan->pemasukan ?? 0),
                    'pengeluaran' => (float) ($mingguan->pengeluaran ?? 0),
                    'selisih'     => (float) ($mingguan->selisih ?? 0),
                    'label'       => '7 Hari Terakhir',
                ],
                'bulanan' => [
                    'pemasukan'   => (float) ($bulanan->pemasukan ?? 0),
                    'pengeluaran' => (float) ($bulanan->pengeluaran ?? 0),
                    'selisih'     => (float) ($bulanan->selisih ?? 0),
                    'label'       => $hariIni->locale('id')->translatedFormat('F Y'),
                ],
            ],
            'pengeluaranBulanIni' => $pengeluaranBulanIni,
            'sisaTagihanTotal'    => (float) (clone $tagihanQuery)->sum('sisa_tagihan'),
            'jumlahBelumLunas'    => (clone $tagihanQuery)->count(),
            // Ringkasan operasional untuk menu kecil (tidak memakan ruang utama pemilik)
            'peringatan' => [
                'stok_menipis'        => DB::table('v_stok_menipis')->count(),
                'perawatan'           => DB::table('v_pengingat_perawatan')->count(),
                'menunggu_konfirmasi' => DB::table('pesanan')->where('status', 'menunggu_konfirmasi')->count(),
                'menunggu_verifikasi' => DB::table('pembayaran')->where('status', 'menunggu_verifikasi')->count(),
                'sedang_dikerjakan'   => DB::table('pesanan')->whereIn('status', ['diterima', 'dikerjakan'])->count(),
            ],
        ];
    }

    /** Data operasional Karyawan: pesanan masuk, verifikasi pembayaran, stok menipis, dan perawatan jatuh tempo. */
    private function dataKaryawan(): array
    {
        $antreanKonfirmasi = Pesanan::with(['pelanggan', 'detail.piguraStandar'])
            ->where(function ($q) {
                $q->where('status', 'menunggu_konfirmasi')
                    ->orWhere(fn ($sub) => $sub->where('status', 'menunggu_bahan')->where('jenis', 'standar'));
            })
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $antreanVerifikasi = Pembayaran::with(['pesanan.pelanggan'])
            ->where('status', 'menunggu_verifikasi')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $stokMenipis = DB::table('v_stok_menipis')
            ->orderBy('stok')
            ->orderByDesc('id')
            ->get();

        $perawatanJatuhTempo = DB::table('v_pengingat_perawatan')
            ->orderBy('tanggal_berikutnya')
            ->get();

        return [
            'antreanKonfirmasi'    => $antreanKonfirmasi,
            'countKonfirmasi'      => DB::table('pesanan')->where('status', 'menunggu_konfirmasi')->count(),
            'countMenungguBahan'   => DB::table('pesanan')->where('status', 'menunggu_bahan')->where('jenis', 'standar')->count(),
            'antreanVerifikasi'    => $antreanVerifikasi,
            'countVerifikasi'      => DB::table('pembayaran')->where('status', 'menunggu_verifikasi')->count(),
            'countDikerjakan'      => DB::table('pesanan')->whereIn('status', ['diterima', 'dikerjakan'])->count(),
            'countSiapDiserahkan'  => DB::table('pesanan')->where('status', 'selesai')->count(),
            'stokMenipis'          => $stokMenipis,
            'perawatanJatuhTempo'  => $perawatanJatuhTempo,
        ];
    }

    /** Data Pelanggan: pelacakan progres pesanan langsung di dashboard, status tagihan, dan promo aktif. */
    private function dataPelanggan(int $userId): array
    {
        $pelanggan = Pelanggan::where('user_id', $userId)->first();
        $pesanan = collect();
        $tagihanMap = collect();
        $ringkasan = [
            'berjalan'     => 0,
            'siap_diambil' => 0,
            'selesai'      => 0,
            'sisa_tagihan' => 0.0,
        ];

        if ($pelanggan) {
            $semuaStatus = Pesanan::where('pelanggan_id', $pelanggan->id)->pluck('status');
            $ringkasan['berjalan'] = $semuaStatus->filter(
                fn ($s) => in_array($s, ['menunggu_konfirmasi', 'diterima', 'menunggu_bahan', 'dikerjakan'], true)
            )->count();
            $ringkasan['siap_diambil'] = $semuaStatus->filter(fn ($s) => $s === 'selesai')->count();
            $ringkasan['selesai'] = $semuaStatus->filter(fn ($s) => $s === 'diambil_diantar')->count();

            $pesanan = Pesanan::with(['detail.modelPigura', 'pembayaran'])
                ->where('pelanggan_id', $pelanggan->id)
                ->whereNotIn('status', ['diambil_diantar', 'dibatalkan'])
                ->orderByRaw("FIELD(status, 'selesai', 'dikerjakan', 'diterima', 'menunggu_bahan', 'menunggu_konfirmasi')")
                ->orderByDesc('id')
                ->limit(6)
                ->get();

            $tagihanSemua = DB::table('v_pesanan_tagihan')
                ->whereIn('pesanan_id', Pesanan::where('pelanggan_id', $pelanggan->id)->pluck('id'))
                ->get()
                ->keyBy('pesanan_id');

            $tagihanMap = $tagihanSemua;
            $ringkasan['sisa_tagihan'] = (float) $tagihanSemua
                ->filter(fn ($t) => ! in_array($t->status, ['dibatalkan', 'menunggu_konfirmasi'], true) && (float) $t->sisa_tagihan > 0)
                ->sum('sisa_tagihan');
        }

        $hariIni = today()->toDateString();
        $promosiAktif = Promosi::where('aktif', true)
            ->where(fn ($q) => $q->whereNull('mulai')->orWhere('mulai', '<=', $hariIni))
            ->where(fn ($q) => $q->whereNull('selesai')->orWhere('selesai', '>=', $hariIni))
            ->orderByDesc('id')
            ->limit(2)
            ->get();

        return [
            'pesanan'      => $pesanan,
            'tagihanMap'   => $tagihanMap,
            'ringkasan'    => $ringkasan,
            'promosiAktif' => $promosiAktif,
        ];
    }
}
