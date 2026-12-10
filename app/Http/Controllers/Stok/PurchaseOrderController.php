<?php

namespace App\Http\Controllers\Stok;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stok\PurchaseOrderRequest;
use App\Models\BahanBaku;
use App\Models\Distributor;
use App\Models\PiguraStandar;
use App\Models\PurchaseOrder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Purchase order (pemilik). Alur status: draft -> terkirim -> dikonfirmasi -> dikirim -> diterima
// (status 'diterima' diatur trigger saat semua item selesai diterima) atau terkirim -> tidak_tersedia.
class PurchaseOrderController extends Controller
{
    // View: stok.purchase-order.index — $daftar (paginator + distributor), $status
    public function index(Request $request)
    {
        $status = $request->validate([
            'status' => ['nullable', 'in:draft,terkirim,dikonfirmasi,dikirim,diterima,tidak_tersedia'],
        ])['status'] ?? null;

        $daftar = PurchaseOrder::with('distributor')
            ->when($status, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('stok.purchase-order.index', compact('daftar', 'status'));
    }

    // View: stok.purchase-order.create — $distributor, $bahan, $standar (item PO: bahan baku atau pigura standar)
    public function create()
    {
        return view('stok.purchase-order.create', [
            'distributor' => Distributor::orderBy('nama')->get(),
            'bahan'       => BahanBaku::orderBy('nama')->get(),
            'standar'     => PiguraStandar::orderBy('id')->get(),
        ]);
    }

    public function store(PurchaseOrderRequest $request)
    {
        $data = $request->validated();

        for ($coba = 1; ; $coba++) {
            try {
                $po = DB::transaction(function () use ($data) {
                    $po = new PurchaseOrder();
                    $po->forceFill([
                        'no_po'          => $this->buatNoPo(),
                        'distributor_id' => $data['distributor_id'],
                        'dibuat_oleh'    => auth()->id(),
                        'tanggal'        => $data['tanggal'],
                        'status'         => 'draft',
                    ])->save();

                    $this->isiDetail($po->id, $data['items']);

                    return $po;
                });
                break;
            } catch (UniqueConstraintViolationException $e) {
                if ($coba >= 5) {
                    throw $e;
                }
            }
        }

        return redirect()->route('stok.purchase-order.show', $po)->with('sukses', 'PO ' . $po->no_po . ' dibuat sebagai draft.');
    }

    // View: stok.purchase-order.show — $po (+ distributor, detail.bahanBaku, detail.piguraStandar, penerimaan)
    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['distributor', 'detail.bahanBaku', 'detail.piguraStandar', 'penerimaan']);

        return view('stok.purchase-order.show', ['po' => $purchaseOrder]);
    }

    // View: stok.purchase-order.edit — $po (+ detail), $distributor, $bahan, $standar   [hanya draft]
    public function edit(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== 'draft') {
            return redirect()->route('stok.purchase-order.show', $purchaseOrder)
                ->withErrors(['status' => 'Hanya PO berstatus draft yang bisa diubah.']);
        }

        $purchaseOrder->load('detail');

        return view('stok.purchase-order.edit', [
            'po'          => $purchaseOrder,
            'distributor' => Distributor::orderBy('nama')->get(),
            'bahan'       => BahanBaku::orderBy('nama')->get(),
            'standar'     => PiguraStandar::orderBy('id')->get(),
        ]);
    }

    public function update(PurchaseOrderRequest $request, PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== 'draft') {
            return back()->withErrors(['status' => 'Hanya PO berstatus draft yang bisa diubah.']);
        }

        $data = $request->validated();

        DB::transaction(function () use ($purchaseOrder, $data) {
            $purchaseOrder->forceFill([
                'distributor_id' => $data['distributor_id'],
                'tanggal'        => $data['tanggal'],
            ])->save();

            // draft belum punya penerimaan, jadi detail aman diganti seluruhnya
            DB::table('detail_po')->where('po_id', $purchaseOrder->id)->delete();
            $this->isiDetail($purchaseOrder->id, $data['items']);
        });

        return redirect()->route('stok.purchase-order.show', $purchaseOrder)->with('sukses', 'Draft PO diperbarui.');
    }

    // draft -> terkirim
    public function kirim(PurchaseOrder $purchaseOrder)
    {
        return $this->pindahStatus($purchaseOrder, 'draft', 'terkirim', [], 'PO dikirim ke distributor.');
    }

    // terkirim -> dikonfirmasi (jadwal kirim wajib; harga_kesepakatan opsional per detail PO) atau tidak_tersedia
    public function balasan(Request $request, PurchaseOrder $purchaseOrder)
    {
        $hasil = $request->validate(['hasil' => ['required', 'in:dikonfirmasi,tidak_tersedia']])['hasil'];

        if ($hasil === 'dikonfirmasi') {
            $validated = $request->validate([
                'jadwal_kirim'        => ['required', 'date'],
                'harga_kesepakatan'   => ['nullable', 'array'],
                'harga_kesepakatan.*' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            ]);

            if ($purchaseOrder->status !== 'terkirim') {
                return back()->withErrors(['status' => "Perpindahan ke dikonfirmasi hanya bisa dari status terkirim (sekarang: {$purchaseOrder->status})."]);
            }

            DB::transaction(function () use ($purchaseOrder, $validated): void {
                $purchaseOrder->forceFill([
                    'jadwal_kirim' => $validated['jadwal_kirim'],
                    'status'       => 'dikonfirmasi',
                ])->save();

                foreach ($validated['harga_kesepakatan'] ?? [] as $detailId => $harga) {
                    if ($harga === null || $harga === '') {
                        continue;
                    }

                    DB::table('detail_po')
                        ->where('id', (int) $detailId)
                        ->where('po_id', $purchaseOrder->id)
                        ->update(['harga_kesepakatan' => $harga]);
                }
            });

            return redirect()->route('stok.purchase-order.show', $purchaseOrder)->with('sukses', 'Balasan distributor dicatat.');
        }

        $extra = $request->validate(['catatan_distributor' => ['required', 'string']]);

        return $this->pindahStatus($purchaseOrder, 'terkirim', $hasil, $extra, 'Balasan distributor dicatat.');
    }

    // dikonfirmasi -> dikirim
    public function dikirim(PurchaseOrder $purchaseOrder)
    {
        return $this->pindahStatus($purchaseOrder, 'dikonfirmasi', 'dikirim', [], 'PO ditandai sudah dikirim distributor.');
    }

    private function pindahStatus(PurchaseOrder $po, string $dari, string $ke, array $extra, string $pesan)
    {
        if ($po->status !== $dari) {
            return back()->withErrors(['status' => "Perpindahan ke {$ke} hanya bisa dari status {$dari} (sekarang: {$po->status})."]);
        }

        $po->forceFill($extra + ['status' => $ke])->save();

        return redirect()->route('stok.purchase-order.show', $po)->with('sukses', $pesan);
    }

    private function isiDetail(int $poId, array $items): void
    {
        foreach ($items as $it) {
            DB::table('detail_po')->insert([
                'po_id'             => $poId,
                'bahan_baku_id'     => ($it['bahan_baku_id'] ?? null) ?: null,
                'pigura_standar_id' => ($it['pigura_standar_id'] ?? null) ?: null,
                'jumlah'            => $it['jumlah'],
                'harga_kesepakatan' => $it['harga_kesepakatan'] ?? null,
            ]);
        }
    }

    // Format: PO-YYYYMMDD-001
    private function buatNoPo(): string
    {
        $awalan = 'PO-' . now()->format('Ymd') . '-';
        $terakhir = DB::table('purchase_order')->where('no_po', 'like', $awalan . '%')->max('no_po');
        $urut = $terakhir ? ((int) substr($terakhir, -3)) + 1 : 1;

        return $awalan . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }
}
