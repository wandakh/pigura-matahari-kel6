<?php

namespace App\Http\Controllers\Stok;

use App\Http\Controllers\Controller;
use App\Models\DetailPenerimaan;
use App\Models\DetailPo;
use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Penerimaan barang dari PO (pemilik + karyawan — FR18).
// Stok bertambah otomatis lewat trigger trg_detail_penerimaan_ai; penerimaan tidak bisa diubah/dihapus.
class PenerimaanBarangController extends Controller
{
    // View: stok.penerimaan.index — $daftar (paginator + purchaseOrder.distributor, penerima)
    public function index()
    {
        $daftar = PenerimaanBarang::with(['purchaseOrder.distributor', 'penerima'])
            ->orderByDesc('id')
            ->paginate(15);

        return view('stok.penerimaan.index', compact('daftar'));
    }

    // View: stok.penerimaan.create — $daftarPo (PO status dikonfirmasi/dikirim + detail & sisa), $poTerpilih
    public function create(Request $request)
    {
        $daftarPo = PurchaseOrder::with(['distributor', 'detail.bahanBaku', 'detail.piguraStandar', 'detail.detailPenerimaan'])
            ->whereIn('status', ['dikonfirmasi', 'dikirim'])
            ->orderByDesc('id')
            ->get();

        $poId = $request->query('po_id');
        $poTerpilih = $poId
            ? $daftarPo->firstWhere('id', (int) $poId)
            : $daftarPo->first();

        return view('stok.penerimaan.create', compact('daftarPo', 'poTerpilih'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'po_id'                   => ['required', 'integer', 'exists:purchase_order,id'],
            'tanggal_terima'          => ['required', 'date'],
            'items'                   => ['required', 'array', 'min:1', 'max:100'],
            'items.*.detail_po_id'    => ['required', 'integer', 'exists:detail_po,id'],
            'items.*.jumlah_diterima' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        $po = PurchaseOrder::with('detail')->findOrFail($data['po_id']);
        if (! in_array($po->status, ['dikonfirmasi', 'dikirim'], true)) {
            return back()->withInput()->withErrors([
                'po_id' => 'Hanya PO berstatus dikonfirmasi atau dikirim yang bisa dicatat penerimaannya.',
            ]);
        }

        $detailPoValid = $po->detail->pluck('id')->map(fn ($id) => (int) $id)->all();

        // Ambil item yang benar-benar diterima (> 0)
        $barisTerima = collect($data['items'])
            ->filter(fn ($it) => (int) $it['jumlah_diterima'] > 0)
            ->values();

        if ($barisTerima->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Minimal satu item harus memiliki jumlah diterima lebih dari 0.',
            ]);
        }

        foreach ($barisTerima as $it) {
            if (! in_array((int) $it['detail_po_id'], $detailPoValid, true)) {
                throw ValidationException::withMessages([
                    'items' => 'Item yang diterima bukan bagian dari PO penerimaan ini.',
                ]);
            }
        }

        try {
            $penerimaan = DB::transaction(function () use ($po, $data, $barisTerima) {
                $penerimaan = new PenerimaanBarang();
                $penerimaan->forceFill([
                    'po_id'          => $po->id,
                    'diterima_oleh'  => auth()->id(),
                    'tanggal_terima' => $data['tanggal_terima'],
                ])->save();

                foreach ($barisTerima as $it) {
                    $detail = new DetailPenerimaan();
                    $detail->forceFill([
                        'penerimaan_id'   => $penerimaan->id,
                        'detail_po_id'    => (int) $it['detail_po_id'],
                        'jumlah_diterima' => (int) $it['jumlah_diterima'],
                    ])->save();
                }

                // Cek apakah seluruh item PO sudah diterima penuh -> naikkan status PO menjadi 'diterima'
                $semuaDetail = DetailPo::where('po_id', $po->id)->get();
                $selesaiSemua = $semuaDetail->every(function ($d) {
                    $sudah = (int) DetailPenerimaan::where('detail_po_id', $d->id)->sum('jumlah_diterima');
                    return $sudah >= (int) $d->jumlah;
                });

                if ($selesaiSemua) {
                    $po->forceFill(['status' => 'diterima'])->save();
                }

                return $penerimaan;
            });
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['penerimaan' => PesanDb::ramah($e)]);
        }

        return redirect()->route('stok.penerimaan.show', $penerimaan)
            ->with('sukses', 'Penerimaan barang dicatat dan stok bertambah otomatis.');
    }

    // View: stok.penerimaan.show — $penerimaan (+ purchaseOrder.distributor, penerima, detail.detailPo.bahanBaku/piguraStandar)
    public function show(PenerimaanBarang $penerimaan)
    {
        $penerimaan->load([
            'purchaseOrder.distributor',
            'penerima',
            'detail.detailPo.bahanBaku',
            'detail.detailPo.piguraStandar',
        ]);

        return view('stok.penerimaan.show', compact('penerimaan'));
    }
}
