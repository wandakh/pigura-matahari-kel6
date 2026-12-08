<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pesanan\PesananRequest;
use App\Models\AkunPembayaran;
use App\Models\ModelPigura;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\PiguraStandar;
use App\Services\PesananService;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;

// Pesanan untuk pelanggan: ajukan daring, lacak, batalkan. Selalu atas nama akun yang login.
class PesananSayaController extends Controller
{
    public function __construct(private PesananService $layanan)
    {
    }

    // View: pesanan.saya.index — $pesanan (paginator milik pelanggan ini)
    public function index()
    {
        $pesanan = Pesanan::where('pelanggan_id', $this->pelangganSaya()->id)
            ->orderByDesc('id')->paginate(10);

        return view('pesanan.saya.index', compact('pesanan'));
    }

    // View: pesanan.saya.create — $models (aktif + warna), $standar (tanpa kolom stok — ERD 6.4)
    public function create()
    {
        return view('pesanan.saya.create', [
            'models'  => ModelPigura::where('aktif', true)->with('warna')->orderBy('nama')->get(),
            'standar' => PiguraStandar::orderBy('id')->get(['id', 'ukuran', 'harga']),
        ]);
    }

    // Status awal 'menunggu_konfirmasi', belum ada karyawan pencatat, stok BELUM terpotong (baru saat dikonfirmasi).
    public function store(PesananRequest $request)
    {
        $header = $request->headerData() + ['pelanggan_id' => $this->pelangganSaya()->id];

        try {
            $pesanan = $this->layanan->simpan($header, $request->validated()['items'], 'daring');
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['pesanan' => PesanDb::ramah($e)]);
        }

        return redirect()->route('pesanan.saya.show', $pesanan)
            ->with('sukses', 'Pesanan diajukan dengan nomor ' . $pesanan->no_nota . '. Menunggu konfirmasi toko.');
    }

    // View: pesanan.saya.show — $pesanan (+ detail, pembayaran), $tagihan, $akunPembayaran, $minimalDp
    public function show(Pesanan $pesanan)
    {
        $this->pastikanMilikSaya($pesanan);
        $pesanan->load([
            'detail.modelPigura',
            'detail.warna',
            'detail.piguraStandar',
            'pembayaran.akunPembayaran',
            'pembayaran.verifikator',
        ]);

        $tagihan = $this->layanan->tagihan($pesanan->id);

        return view('pesanan.saya.show', [
            'pesanan'        => $pesanan,
            'tagihan'        => $tagihan,
            'akunPembayaran' => AkunPembayaran::where('aktif', true)->orderBy('metode')->orderBy('id')->get(),
            'minimalDp'      => $this->layanan->minimalDp((float) ($tagihan->total_harga ?? 0)),
        ]);
    }

    // Pelanggan hanya bisa membatalkan sebelum dikonfirmasi (belum ada stok yang terpotong, jadi cukup ubah status).
    public function batal(Pesanan $pesanan)
    {
        $this->pastikanMilikSaya($pesanan);

        if ($pesanan->status !== 'menunggu_konfirmasi') {
            return back()->withErrors(['batal' => 'Pesanan yang sudah dikonfirmasi tidak bisa dibatalkan sendiri. Hubungi toko.']);
        }

        $pesanan->forceFill(['status' => 'dibatalkan'])->save();

        return redirect()->route('pesanan.saya.index')->with('sukses', 'Pesanan dibatalkan.');
    }

    private function pelangganSaya(): Pelanggan
    {
        return Pelanggan::where('user_id', auth()->id())->firstOrFail();
    }

    // Pesanan orang lain dijawab 404 supaya keberadaannya tidak bocor.
    private function pastikanMilikSaya(Pesanan $pesanan): void
    {
        abort_unless((int) $pesanan->pelanggan_id === (int) $this->pelangganSaya()->id, 404);
    }
}
