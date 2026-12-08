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
use Illuminate\Http\Request;

// Pesanan untuk staf (pemilik + karyawan): daftar, catat pesanan toko, detail.
class PesananController extends Controller
{
    public function __construct(private PesananService $layanan)
    {
    }

    // View: pesanan.pesanan.index — $pesanan (paginator + pelanggan), $filter (q, status, dari, sampai)
    public function index(Request $request)
    {
        $filter = $request->validate([
            'q'      => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:menunggu_konfirmasi,diterima,menunggu_bahan,dikerjakan,selesai,diambil_diantar,dibatalkan'],
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $q = $filter['q'] ?? null;

        $pesanan = Pesanan::with('pelanggan')
            ->when($q, fn ($x) => $x->where(
                fn ($w) => $w->where('no_nota', 'like', "%{$q}%")
                    ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$q}%"))
            ))
            ->when($filter['status'] ?? null, fn ($x, $s) => $x->where('status', $s))
            ->when($filter['dari'] ?? null, fn ($x, $d) => $x->whereDate('tanggal_pesan', '>=', $d))
            ->when($filter['sampai'] ?? null, fn ($x, $d) => $x->whereDate('tanggal_pesan', '<=', $d))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('pesanan.pesanan.index', compact('pesanan', 'filter'));
    }

    // View: pesanan.pesanan.create — $pelanggan, $models (aktif + warna), $standar
    // Warna per model juga tersedia lewat route pesanan.data.warna (JSON) untuk dropdown berantai.
    public function create()
    {
        return view('pesanan.pesanan.create', [
            'pelanggan' => Pelanggan::orderBy('nama')->get(['id', 'nama', 'no_hp']),
            'models'    => ModelPigura::where('aktif', true)->with('warna')->orderBy('nama')->get(),
            'standar'   => PiguraStandar::orderBy('id')->get(),
        ]);
    }

    // Pesanan toko: disimpan lalu langsung diterima oleh karyawan yang login (prosedur sp_terima_pesanan).
    // Hasilnya 'diterima', atau 'menunggu_bahan' bila stok pigura standar kurang.
    public function store(PesananRequest $request)
    {
        try {
            $pesanan = $this->layanan->simpan($request->headerData(), $request->validated()['items'], 'toko');
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['pesanan' => PesanDb::ramah($e)]);
        }

        try {
            $status = $this->layanan->terima($pesanan->id, auth()->id());
        } catch (QueryException $e) {
            // pesanan sudah tersimpan (menunggu_konfirmasi); bisa diterima ulang dari antrean
            return redirect()->route('pesanan.pesanan.show', $pesanan)
                ->withErrors(['pesanan' => PesanDb::ramah($e) . ' Pesanan sudah tersimpan, silakan konfirmasi lewat antrean.']);
        }

        $respons = redirect()->route('pesanan.pesanan.show', $pesanan)
            ->with('sukses', 'Pesanan ' . $pesanan->no_nota . ' dicatat.');

        if ($status === 'menunggu_bahan') {
            $respons->with('peringatan', 'Stok pigura standar tidak cukup, pesanan berstatus menunggu_bahan.');
        }

        return $respons;
    }

    // View: pesanan.pesanan.show — $pesanan (+ detail, pembayaran, pelanggan, pencatat), $tagihan, $transisi, $akunPembayaran, $minimalDp
    public function show(Pesanan $pesanan)
    {
        $pesanan->load([
            'pelanggan',
            'pencatat',
            'detail.modelPigura',
            'detail.warna',
            'detail.piguraStandar',
            'pembayaran.akunPembayaran',
            'pembayaran.verifikator',
        ]);

        $tagihan = $this->layanan->tagihan($pesanan->id);

        return view('pesanan.pesanan.show', [
            'pesanan'        => $pesanan,
            'tagihan'        => $tagihan,
            'transisi'       => $this->layanan->transisiTersedia($pesanan),
            'akunPembayaran' => AkunPembayaran::where('aktif', true)->orderBy('metode')->orderBy('id')->get(),
            'minimalDp'      => $this->layanan->minimalDp((float) ($tagihan->total_harga ?? 0)),
        ]);
    }
}
