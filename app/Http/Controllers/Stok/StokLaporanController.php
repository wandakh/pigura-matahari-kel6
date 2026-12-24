<?php

namespace App\Http\Controllers\Stok;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stok\RestokOtomatisRequest;
use App\Models\Distributor;
use App\Services\RestokService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StokLaporanController extends Controller
{
    public function __construct(private RestokService $restok)
    {
    }

    public function menipis(): View
    {
        $daftar = $this->restok->daftarRekomendasi();
        $distributor = Distributor::orderBy('nama')->get();
        $poBerjalan = $this->restok->poBerjalan();

        // Prioritaskan Sumber Karya Frame sebagai distributor default pada asisten restok WA.
        $distributorDefault = $distributor->first(
            fn (Distributor $d): bool => stripos($d->nama, 'Sumber Karya') !== false && RestokService::formatNomorWa($d->kontak) !== null
        ) ?? $distributor->first(
            fn (Distributor $d): bool => RestokService::formatNomorWa($d->kontak) !== null
        );

        return view('stok.menipis', compact('daftar', 'distributor', 'distributorDefault', 'poBerjalan'));
    }

    public function pesanRestokWa(RestokOtomatisRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $distributor = Distributor::findOrFail($data['distributor_id']);

        $po = $this->restok->buatPoOtomatis($distributor, $data['items'], auth()->id());
        $waUrl = $this->restok->buatUrlWaDariPo($po);
        $poUrl = route('stok.purchase-order.show', $po);
        $pesanSukses = "Draft {$po->no_po} disiapkan dan WhatsApp terbuka. Konfirmasi jika pesan sudah dikirim, atau hapus draft bila batal.";

        if ($request->expectsJson()) {
            $request->session()->flash('sukses', $pesanSukses);

            return response()->json([
                'no_po'  => $po->no_po,
                'po_url' => $poUrl,
                'wa_url' => $waUrl,
            ]);
        }

        return redirect()
            ->to($poUrl)
            ->with('sukses', $pesanSukses)
            ->with('wa_restok_url', $waUrl);
    }

    public function riwayatHarga(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $daftar = DB::table('v_riwayat_harga_beli')
            ->when($q !== '', fn ($query) => $query->where(
                fn ($w) => $w->where('barang', 'like', "%{$q}%")->orWhere('distributor', 'like', "%{$q}%")
            ))
            ->orderByDesc('tanggal')
            ->paginate(20)
            ->withQueryString();

        return view('stok.riwayat-harga', compact('daftar', 'q'));
    }
}
