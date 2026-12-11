<?php

namespace App\Http\Controllers\Stok;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stok\StorePenerimaanBarangRequest;
use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use App\Services\PenerimaanBarangService;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenerimaanBarangController extends Controller
{
    public function __construct(private PenerimaanBarangService $layanan)
    {
    }

    public function index(): View
    {
        $daftar = PenerimaanBarang::with(['purchaseOrder.distributor', 'penerima'])
            ->orderByDesc('id')
            ->paginate(15);

        return view('stok.penerimaan.index', compact('daftar'));
    }

    public function create(Request $request): View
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

    public function store(StorePenerimaanBarangRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $hasil = $this->layanan->catat(
                (int) $data['po_id'],
                $data['tanggal_terima'],
                $data['items'],
                auth()->id(),
            );
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['penerimaan' => PesanDb::ramah($e)]);
        }

        $penerimaan = $hasil['penerimaan'];
        $pengeluaran = $hasil['pengeluaran'];

        $pesan = $pengeluaran
            ? 'Penerimaan barang dicatat, stok bertambah otomatis, dan pengeluaran bahan Rp '
                . number_format((float) $pengeluaran->nominal, 0, ',', '.')
                . ' tercatat otomatis ke laporan keuangan.'
            : 'Penerimaan barang dicatat dan stok bertambah otomatis.';

        return redirect()->route('stok.penerimaan.show', $penerimaan)->with('sukses', $pesan);
    }

    public function show(PenerimaanBarang $penerimaan): View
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
