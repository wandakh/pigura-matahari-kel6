<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pesanan\UnggahBuktiRequest;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Services\PesananService;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

// Pelanggan membayar pesanannya sendiri dengan mengunggah bukti. Status awal 'menunggu_verifikasi';
// baru dihitung ke tagihan setelah staf memverifikasi (VerifikasiController).
class PembayaranSayaController extends Controller
{
    public function __construct(private PesananService $layanan)
    {
    }

    // View: pesanan.saya.bayar — $pesanan, $tagihan (v_pesanan_tagihan), $minimalDp (rupiah), $akun (akun_pembayaran aktif)
    public function create(Pesanan $pesanan)
    {
        $this->pastikanMilikSaya($pesanan);
        $this->pastikanBisaBayar($pesanan);
        $tagihan = $this->layanan->tagihan($pesanan->id);

        return view('pesanan.saya.bayar', [
            'pesanan'   => $pesanan,
            'tagihan'   => $tagihan,
            'minimalDp' => $this->layanan->minimalDp((float) $tagihan->total_harga),
            'akun'      => DB::table('akun_pembayaran')->where('aktif', 1)->orderBy('metode')->orderBy('id')->get(),
        ]);
    }

    public function store(UnggahBuktiRequest $request, Pesanan $pesanan)
    {
        $this->pastikanMilikSaya($pesanan);
        $data = $request->validated();
        $nominal = round((float) $data['nominal'], 2);

        $path = $request->file('bukti')->store('bukti-bayar', 'public'); // butuh `php artisan storage:link`

        try {
            DB::transaction(function () use ($pesanan, $data, $nominal, $path) {
                $terkunci = Pesanan::lockForUpdate()->findOrFail($pesanan->id);
                $this->pastikanBisaBayar($terkunci);
                $this->layanan->periksaNominal($this->layanan->tagihan($terkunci->id), $data['jenis'], $nominal, $terkunci->id);

                DB::table('pembayaran')->insert([
                    'pesanan_id'         => $terkunci->id,
                    'jenis'              => $data['jenis'],
                    'metode'             => $data['metode'],
                    'nominal'            => $nominal,
                    'tanggal'            => now(),
                    'status'             => 'menunggu_verifikasi',
                    'akun_pembayaran_id' => $data['akun_pembayaran_id'],
                    'bukti_path'         => $path,
                    'no_referensi'       => $data['no_referensi'] ?? null,
                    'dibuat_oleh'        => auth()->id(),
                ]);
            });
        } catch (ValidationException|QueryException $e) {
            Storage::disk('public')->delete($path); // gagal: jangan tinggalkan file bukti yatim

            if ($e instanceof QueryException) {
                return back()->withInput()->withErrors(['nominal' => PesanDb::ramah($e)]);
            }
            throw $e;
        }

        return redirect()->route('pesanan.saya.show', $pesanan)
            ->with('sukses', 'Bukti pembayaran terkirim, menunggu verifikasi toko.');
    }

    private function pastikanMilikSaya(Pesanan $pesanan): void
    {
        $pelangganId = Pelanggan::where('user_id', auth()->id())->value('id');
        abort_unless($pelangganId && (int) $pelangganId === (int) $pesanan->pelanggan_id, 404);
    }

    private function pastikanBisaBayar(Pesanan $pesanan): void
    {
        if (! in_array($pesanan->status, PesananService::STATUS_BISA_BAYAR, true)) {
            throw ValidationException::withMessages(['pembayaran' => 'Pembayaran baru bisa dilakukan setelah pesanan dikonfirmasi toko.']);
        }
    }
}
