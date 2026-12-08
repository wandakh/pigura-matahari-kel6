<?php

namespace App\Http\Controllers\Stok;

use App\Http\Controllers\Controller;
use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Penerimaan barang dari PO (item bahan baku maupun pigura standar). JANGAN mengubah kolom stok di sini:
// trigger pada detail_penerimaan yang menambah stok dan memvalidasi jumlah. Status PO menjadi 'diterima'
// TIDAK diurus trigger: controller ini yang menutup PO setelah semua item lengkap.
class PenerimaanController extends Controller
{
    // View: stok.penerimaan.index — $daftar (PO berstatus dikirim, siap diterima)
    public function index()
    {
        $daftar = PurchaseOrder::with('distributor')->where('status', 'dikirim')->orderBy('jadwal_kirim')->paginate(15);

        return view('stok.penerimaan.index', compact('daftar'));
    }

    // View: stok.penerimaan.create — $po, $baris (per item: detail_po_id, barang, dipesan, diterima, sisa)
    public function create(PurchaseOrder $purchaseOrder)
    {
        $this->pastikanDikirim($purchaseOrder);

        return view('stok.penerimaan.create', [
            'po'    => $purchaseOrder->load('distributor'),
            'baris' => $this->barisSisa($purchaseOrder->id),
        ]);
    }

    public function store(Request $request, PurchaseOrder $purchaseOrder)
    {
        $data = $request->validate([
            'tanggal_terima' => ['required', 'date', 'before_or_equal:today'],
            'jumlah'         => ['required', 'array'],
            'jumlah.*'       => ['nullable', 'integer', 'min:0'], // kunci array = detail_po_id
        ]);

        DB::transaction(function () use ($purchaseOrder, $data) {
            $po = PurchaseOrder::lockForUpdate()->findOrFail($purchaseOrder->id);
            $this->pastikanDikirim($po);

            $sisa = $this->barisSisa($po->id)->keyBy('detail_po_id');
            $diterima = [];

            foreach ($data['jumlah'] as $detailPoId => $jumlah) {
                $jumlah = (int) $jumlah;
                if ($jumlah === 0) {
                    continue;
                }
                $baris = $sisa->get((int) $detailPoId);
                if (! $baris) {
                    throw ValidationException::withMessages(['jumlah' => 'Ada item yang bukan bagian dari PO ini.']);
                }
                if ($jumlah > $baris->sisa) {
                    throw ValidationException::withMessages(["jumlah.$detailPoId" => "Jumlah {$baris->barang} melebihi sisa yang dipesan ({$baris->sisa})."]);
                }
                $diterima[(int) $detailPoId] = $jumlah;
            }

            if ($diterima === []) {
                throw ValidationException::withMessages(['jumlah' => 'Isi minimal satu item yang diterima.']);
            }

            $penerimaan = new PenerimaanBarang();
            $penerimaan->forceFill([
                'po_id'          => $po->id,
                'diterima_oleh'  => auth()->id(),
                'tanggal_terima' => $data['tanggal_terima'],
            ])->save();

            foreach ($diterima as $detailPoId => $jumlah) {
                DB::table('detail_penerimaan')->insert([
                    'penerimaan_id'   => $penerimaan->id,
                    'detail_po_id'    => $detailPoId,
                    'jumlah_diterima' => $jumlah,
                ]);
            }

            // semua item sudah penuh => PO selesai (penerimaan sebagian membuatnya tetap 'dikirim')
            if (! $this->barisSisa($po->id)->contains(fn ($b) => $b->sisa > 0)) {
                $po->forceFill(['status' => 'diterima'])->save();
            }
        });

        return redirect()->route('stok.penerimaan.show', $purchaseOrder)->with('sukses', 'Penerimaan barang dicatat.');
    }

    // View: stok.penerimaan.show — $po (+ distributor), $baris (progres per item), $riwayat (penerimaan + daftar_item: barang, jumlah_diterima)
    public function show(PurchaseOrder $purchaseOrder)
    {
        return view('stok.penerimaan.show', [
            'po'      => $purchaseOrder->load('distributor'),
            'baris'   => $this->barisSisa($purchaseOrder->id),
            'riwayat' => PenerimaanBarang::with('penerima')->where('po_id', $purchaseOrder->id)->orderByDesc('id')->get()
                ->map(function ($p) {
                    $p->daftar_item = DB::table('detail_penerimaan as x')
                        ->join('detail_po as d', 'd.id', '=', 'x.detail_po_id')
                        ->leftJoin('bahan_baku as b', 'b.id', '=', 'd.bahan_baku_id')
                        ->leftJoin('pigura_standar as ps', 'ps.id', '=', 'd.pigura_standar_id')
                        ->where('x.penerimaan_id', $p->id)
                        ->selectRaw("COALESCE(b.nama, CONCAT('Pigura ', ps.ukuran)) as barang, x.jumlah_diterima")
                        ->get();

                    return $p;
                }),
        ]);
    }

    private function pastikanDikirim(PurchaseOrder $po): void
    {
        if ($po->status !== 'dikirim') {
            throw ValidationException::withMessages(['status' => 'Hanya PO berstatus dikirim yang bisa diterima (sekarang: ' . $po->status . ').']);
        }
    }

    /** Progres tiap item PO: dipesan, sudah diterima, sisa. */
    private function barisSisa(int $poId)
    {
        return DB::table('detail_po as d')
            ->leftJoin('bahan_baku as b', 'b.id', '=', 'd.bahan_baku_id')
            ->leftJoin('pigura_standar as ps', 'ps.id', '=', 'd.pigura_standar_id')
            ->leftJoin('detail_penerimaan as x', 'x.detail_po_id', '=', 'd.id')
            ->where('d.po_id', $poId)
            ->groupBy('d.id', 'd.jumlah', 'b.nama', 'ps.ukuran')
            ->selectRaw("d.id as detail_po_id, COALESCE(b.nama, CONCAT('Pigura ', ps.ukuran)) as barang, d.jumlah as dipesan, COALESCE(SUM(x.jumlah_diterima), 0) as diterima, d.jumlah - COALESCE(SUM(x.jumlah_diterima), 0) as sisa")
            ->orderBy('d.id')
            ->get()
            ->map(function ($r) {
                $r->dipesan = (int) $r->dipesan;
                $r->diterima = (int) $r->diterima;
                $r->sisa = (int) $r->sisa;

                return $r;
            });
    }
}
