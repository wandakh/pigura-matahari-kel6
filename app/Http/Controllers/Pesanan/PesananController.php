<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pesanan\PesananRequest;
use App\Models\AkunPembayaran;
use App\Models\ModelPigura;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\PiguraStandar;
use App\Models\Promosi;
use App\Services\PesananService;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            'status' => ['nullable', 'in:semua,menunggu_konfirmasi,diterima,menunggu_bahan,dikerjakan,selesai,diambil_diantar,dibatalkan'],
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $q = $filter['q'] ?? null;
        $statusDipilih = $filter['status'] ?? null;

        $pesanan = Pesanan::with(['pelanggan', 'detail.piguraStandar'])
            ->when($q, fn ($x) => $x->where(
                fn ($w) => $w->where('no_nota', 'like', "%{$q}%")
                    ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$q}%"))
            ))
            ->when(
                $statusDipilih === null || $statusDipilih === '',
                fn ($x) => $x->whereNotIn('status', ['selesai', 'diambil_diantar', 'dibatalkan']),
                fn ($x) => $statusDipilih !== 'semua' ? $x->where('status', $statusDipilih) : $x
            )
            ->when($filter['dari'] ?? null, fn ($x, $d) => $x->whereDate('tanggal_pesan', '>=', $d))
            ->when($filter['sampai'] ?? null, fn ($x, $d) => $x->whereDate('tanggal_pesan', '<=', $d))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $ids = $pesanan->getCollection()->pluck('id');
        $sisaTagihanMap = $ids->isEmpty()
            ? collect()
            : DB::table('v_pesanan_tagihan')
                ->whereIn('pesanan_id', $ids)
                ->pluck('sisa_tagihan', 'pesanan_id');

        $transisiMap = $pesanan->getCollection()->mapWithKeys(
            fn (Pesanan $p) => [$p->id => $this->layanan->transisiTersedia($p)]
        );

        return view('pesanan.pesanan.index', compact('pesanan', 'filter', 'sisaTagihanMap', 'transisiMap'));
    }

    // View: pesanan.pesanan.create — $pelanggan (hanya walk-in tanpa akun daring), $models (aktif + warna), $standar, $promosiAktif
    public function create()
    {
        return view('pesanan.pesanan.create', [
            'pelanggan'    => Pelanggan::whereNull('user_id')->orderBy('nama')->get(['id', 'nama', 'no_hp']),
            'models'       => ModelPigura::where('aktif', true)->with('warna')->orderBy('nama')->get(),
            'standar'      => PiguraStandar::orderBy('id')->get(),
            'promosiAktif' => Promosi::with('modelPigura')->sedangBerlaku()->where('nilai_potongan', '>', 0)->orderByDesc('id')->get(),
        ]);
    }

    // Pesanan toko: disimpan lalu langsung diterima oleh karyawan yang login (prosedur sp_terima_pesanan).
    public function store(PesananRequest $request)
    {
        $header = $request->headerData();

        if ($request->input('mode_pelanggan') === 'baru') {
            $pelangganBaru = new Pelanggan();
            $pelangganBaru->forceFill([
                'user_id' => null,
                'nama'    => trim((string) $request->validated()['pelanggan_baru_nama']),
                'no_hp'   => $request->validated()['pelanggan_baru_no_hp'] ?? null,
                'jenis'   => $request->validated()['pelanggan_baru_jenis'] ?? 'individu',
            ])->save();

            $header['pelanggan_id'] = $pelangganBaru->id;
            if (empty($header['kontak_dihubungi']) && ! empty($pelangganBaru->no_hp)) {
                $header['kontak_dihubungi'] = $pelangganBaru->no_hp;
            }
        }

        try {
            $pesanan = $this->layanan->simpan($header, $request->validated()['items'], 'toko');
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['pesanan' => PesanDb::ramah($e)]);
        }

        try {
            $status = $this->layanan->terima($pesanan->id, auth()->id());
        } catch (QueryException $e) {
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

    // View: pesanan.pesanan.show — $pesanan, $tagihan, $transisi, $akunPembayaran, $minimalDp
    public function show(Pesanan $pesanan)
    {
        $pesanan->load([
            'pelanggan',
            'promosi.modelPigura',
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
