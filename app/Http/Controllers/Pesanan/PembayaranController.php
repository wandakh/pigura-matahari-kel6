<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pesanan\PembayaranRequest;
use App\Models\Pesanan;
use App\Services\PesananService;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Pembayaran yang dicatat staf di toko. Langsung 'terverifikasi' (staf yang menerima uangnya).
// Pembayaran daring (unggah bukti pelanggan) ada di PembayaranSayaController + VerifikasiController.
class PembayaranController extends Controller
{
    public function __construct(private PesananService $layanan)
    {
    }

    // View: pesanan.pembayaran.create — $pesanan, $tagihan (v_pesanan_tagihan), $minimalDp (rupiah), $akun (akun_pembayaran aktif)
    public function create(Pesanan $pesanan)
    {
        $this->pastikanBisaBayar($pesanan);

        return view('pesanan.pembayaran.create', [
            'pesanan'   => $pesanan,
            'tagihan'   => $this->layanan->tagihan($pesanan->id),
            'minimalDp' => $this->layanan->minimalDp((float) $this->layanan->tagihan($pesanan->id)->total_harga),
            'akun'      => DB::table('akun_pembayaran')->where('aktif', 1)->orderBy('metode')->orderBy('id')->get(),
        ]);
    }

    public function store(PembayaranRequest $request, Pesanan $pesanan)
    {
        $data = $request->validated();
        $nominal = round((float) $data['nominal'], 2);

        try {
            DB::transaction(function () use ($pesanan, $data, $nominal) {
                // kunci baris pesanan supaya dua pembayaran bersamaan tidak sama-sama lolos cek sisa
                $terkunci = Pesanan::lockForUpdate()->findOrFail($pesanan->id);
                $this->pastikanBisaBayar($terkunci);

                if ($data['metode'] === 'tunai' && $terkunci->asal === 'daring') {
                    throw ValidationException::withMessages(['metode' => 'Pembayaran tunai hanya untuk pesanan toko.']);
                }

                $this->layanan->periksaNominal($this->layanan->tagihan($terkunci->id), $data['jenis'], $nominal, $terkunci->id);

                DB::table('pembayaran')->insert([
                    'pesanan_id'         => $terkunci->id,
                    'jenis'              => $data['jenis'],
                    'metode'             => $data['metode'],
                    'nominal'            => $nominal,
                    'tanggal'            => now(),
                    'status'             => 'terverifikasi',
                    'akun_pembayaran_id' => $data['metode'] === 'tunai' ? null : $data['akun_pembayaran_id'],
                    'no_referensi'       => $data['no_referensi'] ?? null,
                    'dibuat_oleh'        => auth()->id(),
                    'diverifikasi_oleh'  => auth()->id(),
                    'diverifikasi_pada'  => now(),
                ]);
            });
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['nominal' => PesanDb::ramah($e)]); // pagar terakhir: trigger pembayaran
        }

        return redirect()->route('pesanan.pesanan.show', $pesanan)->with('sukses', 'Pembayaran dicatat.');
    }

    private function pastikanBisaBayar(Pesanan $pesanan): void
    {
        if (! in_array($pesanan->status, PesananService::STATUS_BISA_BAYAR, true)) {
            throw ValidationException::withMessages(['pembayaran' => 'Pesanan berstatus ' . $pesanan->status . ' belum/tidak bisa menerima pembayaran.']);
        }
    }
}
