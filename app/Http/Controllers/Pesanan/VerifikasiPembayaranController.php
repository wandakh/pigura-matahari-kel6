<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Services\PesananService;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

// Verifikasi bukti transfer/QRIS dari pelanggan daring (karyawan + pemilik — ERD Bagian 2).
class VerifikasiPembayaranController extends Controller
{
    public function __construct(private PesananService $layanan)
    {
    }

    // View: pesanan.verifikasi.index — $daftar (paginator + relasi), $status
    public function index(Request $request)
    {
        $status = $request->validate([
            'status' => ['nullable', 'in:menunggu_verifikasi,terverifikasi,ditolak'],
        ])['status'] ?? 'menunggu_verifikasi';

        $daftar = Pembayaran::with(['pesanan.pelanggan', 'akunPembayaran', 'pencatat', 'verifikator'])
            ->where('status', $status)
            ->orderBy($status === 'menunggu_verifikasi' ? 'id' : 'diverifikasi_pada', $status === 'menunggu_verifikasi' ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('pesanan.verifikasi.index', compact('daftar', 'status'));
    }

    // View: pesanan.verifikasi.show — $pembayaran (+ relasi), $tagihan (v_pesanan_tagihan)
    public function show(Pembayaran $pembayaran)
    {
        $pembayaran->load(['pesanan.pelanggan', 'akunPembayaran', 'pencatat', 'verifikator']);
        $tagihan = $this->layanan->tagihan($pembayaran->pesanan_id);

        return view('pesanan.verifikasi.show', compact('pembayaran', 'tagihan'));
    }

    public function terima(Request $request, Pembayaran $pembayaran)
    {
        if ($pembayaran->status !== 'menunggu_verifikasi') {
            return back()->withErrors(['verifikasi' => 'Pembayaran ini sudah diproses sebelumnya.']);
        }

        $pembayaran->loadMissing('pesanan');
        $statusPesanan = $pembayaran->pesanan?->status;
        if (! in_array($statusPesanan, PesananService::STATUS_BISA_BAYAR, true)) {
            return back()->withErrors([
                'verifikasi' => 'Pembayaran tidak bisa diverifikasi karena pesanan berstatus ' . ($statusPesanan ?? 'tidak ditemukan') . '.',
            ]);
        }

        $data = $request->validate([
            'no_referensi' => ['nullable', 'string', 'max:100'],
        ]);

        $noRef = trim((string) ($data['no_referensi'] ?? $pembayaran->no_referensi ?? '')) ?: null;
        if ($noRef !== null) {
            $duplikat = Pembayaran::where('status', 'terverifikasi')
                ->where('no_referensi', $noRef)
                ->where('id', '<>', $pembayaran->id)
                ->exists();

            if ($duplikat) {
                return back()->withErrors(['no_referensi' => 'Nomor referensi ini sudah dipakai pembayaran terverifikasi lain.']);
            }
        }

        try {
            $pembayaran->forceFill([
                'status'            => 'terverifikasi',
                'no_referensi'      => $noRef,
                'diverifikasi_oleh' => auth()->id(),
                'diverifikasi_pada' => now(),
                'catatan'           => null,
            ])->save();
        } catch (QueryException $e) {
            return back()->withErrors(['verifikasi' => PesanDb::ramah($e)]);
        }

        return redirect()->route('pesanan.verifikasi.index')->with('sukses', 'Pembayaran diverifikasi dan masuk omzet.');
    }

    public function tolak(Request $request, Pembayaran $pembayaran)
    {
        if ($pembayaran->status !== 'menunggu_verifikasi') {
            return back()->withErrors(['verifikasi' => 'Pembayaran ini sudah diproses sebelumnya.']);
        }

        $data = $request->validate([
            'catatan' => ['required', 'string', 'max:500'],
        ]);

        $pembayaran->forceFill([
            'status'            => 'ditolak',
            'diverifikasi_oleh' => auth()->id(),
            'diverifikasi_pada' => now(),
            'catatan'           => $data['catatan'],
        ])->save();

        return redirect()->route('pesanan.verifikasi.index')->with('sukses', 'Pembayaran ditolak dengan alasan tercatat.');
    }
}
