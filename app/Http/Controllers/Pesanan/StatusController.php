<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Services\PesananService;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

// Mengubah status pesanan yang sudah diterima: dikerjakan, selesai, penyerahan, dan pembatalan staf.
class StatusController extends Controller
{
    public function __construct(private PesananService $layanan)
    {
    }

    public function ubah(Request $request, Pesanan $pesanan)
    {
        $diizinkan = $this->layanan->transisiTersedia($pesanan);

        $data = $request->validate(['status' => ['required', 'string']]);

        if (! in_array($data['status'], $diizinkan, true)) {
            return back()->withErrors(['status' => 'Perpindahan status ' . $pesanan->status . ' ke ' . $data['status'] . ' tidak diizinkan.']);
        }

        $pesanan->forceFill(['status' => $data['status']])->save();

        $pesan = 'Status pesanan ' . $pesanan->no_nota . ' diubah menjadi ' . str_replace('_', ' ', $data['status']) . '.';

        return $request->boolean('kembali')
            ? back()->with('sukses', $pesan)
            : redirect()->route('pesanan.pesanan.show', $pesanan)->with('sukses', $pesan);
    }

    public function serahkan(Request $request, Pesanan $pesanan)
    {
        if ($pesanan->status !== 'selesai') {
            return back()->withErrors(['status' => 'Hanya pesanan berstatus selesai yang bisa diserahkan.']);
        }

        $data = $request->validate(['metode_penyerahan' => ['required', 'in:diambil,diantar']]);

        if (PesananService::WAJIB_LUNAS_SEBELUM_PENYERAHAN) {
            $sisa = (float) ($this->layanan->tagihan($pesanan->id)->sisa_tagihan ?? 0);
            if ($sisa > 0) {
                return back()->withErrors(['status' => 'Pesanan belum lunas, sisa tagihan Rp ' . number_format($sisa, 0, ',', '.') . '.']);
            }
        }

        $pesanan->forceFill([
            'status'            => 'diambil_diantar',
            'metode_penyerahan' => $data['metode_penyerahan'],
            'tgl_penyerahan'    => now(),
        ])->save();

        $pesan = 'Pesanan ' . $pesanan->no_nota . ' selesai diserahkan (' . $data['metode_penyerahan'] . ').';

        return $request->boolean('kembali')
            ? back()->with('sukses', $pesan)
            : redirect()->route('pesanan.pesanan.show', $pesanan)->with('sukses', $pesan);
    }

    // Pembatalan lewat prosedur sp_batalkan_pesanan: stok pigura standar dikembalikan otomatis bila pesanan sudah 'diterima'.
    // Pesanan yang sudah dikerjakan tidak bisa dibatalkan.
    public function batalkan(Pesanan $pesanan)
    {
        if (! in_array($pesanan->status, PesananService::STATUS_BISA_DIBATALKAN, true)) {
            return back()->withErrors(['status' => 'Pesanan berstatus ' . $pesanan->status . ' tidak bisa dibatalkan.']);
        }

        try {
            $this->layanan->batalkan($pesanan->id);
        } catch (QueryException $e) {
            return back()->withErrors(['status' => PesanDb::ramah($e)]);
        }

        return redirect()->route('pesanan.pesanan.show', $pesanan)->with('sukses', 'Pesanan dibatalkan.');
    }
}
