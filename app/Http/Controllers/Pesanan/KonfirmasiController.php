<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Services\PesananService;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

// Antrean pesanan yang menunggu konfirmasi karyawan (pengajuan daring), dan terima ulang
// pesanan standar yang 'menunggu_bahan' karena stok kurang.
class KonfirmasiController extends Controller
{
    public function __construct(private PesananService $layanan)
    {
    }

    // View: pesanan.antrean.index — $pesanan (paginator, terlama dulu), $status ('menunggu_konfirmasi' | 'menunggu_bahan')
    public function index(Request $request)
    {
        $status = $request->validate(['status' => ['nullable', 'in:menunggu_konfirmasi,menunggu_bahan']])['status']
            ?? 'menunggu_konfirmasi';

        $pesanan = Pesanan::with(['pelanggan', 'detail.piguraStandar'])
            ->where('status', $status)
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('pesanan.antrean.index', compact('pesanan', 'status'));
    }

    // View: pesanan.antrean.show — $pesanan (+ detail), $stokKurang (daftar item standar yang stoknya kurang)
    public function show(Pesanan $pesanan)
    {
        $pesanan->load(['pelanggan', 'detail.modelPigura', 'detail.warna', 'detail.piguraStandar']);

        $stokKurang = $pesanan->detail
            ->filter(fn ($d) => $d->piguraStandar !== null)
            ->groupBy('pigura_standar_id')
            ->map(function ($grp) {
                $standar = $grp->first()->piguraStandar;
                return [
                    'ukuran' => $standar->ukuran,
                    'butuh'  => (int) $grp->sum('jumlah'),
                    'stok'   => (int) $standar->stok,
                ];
            })
            ->filter(fn ($item) => $item['stok'] < $item['butuh'])
            ->values();

        return view('pesanan.antrean.show', compact('pesanan', 'stokKurang'));
    }

    public function konfirmasi(Request $request, Pesanan $pesanan)
    {
        $data = $request->validate([
            'target_selesai'   => ['nullable', 'date', 'after_or_equal:' . $pesanan->tanggal_pesan],
            'kontak_dihubungi' => ['nullable', 'string', 'max:20'],
        ]);

        $bisa = $pesanan->status === 'menunggu_konfirmasi'
            || ($pesanan->status === 'menunggu_bahan' && $pesanan->jenis === 'standar');

        if (! $bisa) {
            return back()->withErrors(['konfirmasi' => 'Pesanan ini tidak bisa diterima dari status ' . $pesanan->status . '.']);
        }

        try {
            $pesanan->forceFill([
                'target_selesai'   => $data['target_selesai'] ?? $pesanan->target_selesai,
                'kontak_dihubungi' => $data['kontak_dihubungi'] ?? $pesanan->kontak_dihubungi,
            ])->save();

            // Prosedur sp_terima_pesanan memotong stok (status 'diterima') atau mengubah ke 'menunggu_bahan' bila stok kurang.
            $status = $this->layanan->terima($pesanan->id, auth()->id());
        } catch (QueryException $e) {
            return back()->withErrors(['konfirmasi' => PesanDb::ramah($e)]);
        }

        $respons = redirect()->route('pesanan.antrean.index')->with('sukses', 'Pesanan ' . $pesanan->no_nota . ' berstatus ' . $status . '.');

        if ($status === 'menunggu_bahan') {
            $respons->with('peringatan', 'Stok pigura standar belum cukup. Pesanan menunggu bahan; terima ulang setelah stok masuk.');
        }

        return $respons;
    }

    // Menolak pengajuan yang belum dikonfirmasi: belum ada stok terpotong, cukup ubah status.
    public function tolak(Pesanan $pesanan)
    {
        if ($pesanan->status !== 'menunggu_konfirmasi') {
            return back()->withErrors(['konfirmasi' => 'Hanya pengajuan yang menunggu konfirmasi yang bisa ditolak.']);
        }

        $pesanan->forceFill(['status' => 'dibatalkan'])->save();

        return redirect()->route('pesanan.antrean.index')->with('sukses', 'Pengajuan ditolak.');
    }
}
