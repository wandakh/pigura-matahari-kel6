<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Services\PesananService;
use Illuminate\Support\Facades\DB;

// Data nota untuk cetak. Staf boleh semua, pelanggan hanya notanya sendiri.
class NotaController extends Controller
{
    public function __construct(private PesananService $layanan)
    {
    }

    // View: pesanan.nota — $pesanan (+ pelanggan, detail), $tagihan (v_pesanan_tagihan), $pembayaran (hanya yang terverifikasi, urut tanggal)
    public function show(Pesanan $pesanan)
    {
        $user = auth()->user();

        if ($user->role === 'pelanggan') {
            $milikku = Pelanggan::where('user_id', $user->id)->value('id');
            abort_unless($milikku && (int) $milikku === (int) $pesanan->pelanggan_id, 403);
        }

        $pesanan->load(['pelanggan', 'detail.modelPigura', 'detail.warna', 'detail.piguraStandar']);

        return view('pesanan.nota', [
            'pesanan'    => $pesanan,
            'tagihan'    => $this->layanan->tagihan($pesanan->id),
            'pembayaran' => DB::table('pembayaran')->where('pesanan_id', $pesanan->id)->where('status', 'terverifikasi')->orderBy('tanggal')->get(),
        ]);
    }
}
