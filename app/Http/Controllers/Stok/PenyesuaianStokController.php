<?php

namespace App\Http\Controllers\Stok;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stok\PenyesuaianStokRequest;
use App\Models\BahanBaku;
use App\Models\PiguraStandar;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

// Tabel mutasi_stok sudah tidak ada, jadi penyesuaian manual mengubah kolom stok langsung (tabel milik modul ini)
// dan hanya dicatat di log aplikasi (storage/logs): siapa, item, stok sebelum/sesudah, alasan.
// Stok tidak pernah boleh minus (CHECK di database + pengecekan di sini supaya pesannya jelas).
class PenyesuaianStokController extends Controller
{
    // View: stok.penyesuaian.create — $bahan, $standar, $alasan (daftar alasan yang diizinkan)
    public function create()
    {
        return view('stok.penyesuaian.create', [
            'bahan'   => BahanBaku::orderBy('nama')->get(),
            'standar' => PiguraStandar::orderBy('id')->get(),
            'alasan'  => PenyesuaianStokRequest::ALASAN,
        ]);
    }

    public function store(PenyesuaianStokRequest $request)
    {
        $data = $request->validated();
        $tabel = $data['objek'] === 'bahan' ? 'bahan_baku' : 'pigura_standar';

        try {
            DB::transaction(function () use ($data, $tabel) {
                $baris = DB::table($tabel)->where('id', $data['item_id'])->lockForUpdate()->first();
                $jumlah = (int) $data['jumlah'];
                $baru = $data['arah'] === 'tambah' ? $baris->stok + $jumlah : $baris->stok - $jumlah;

                if ($baru < 0) {
                    throw ValidationException::withMessages(['jumlah' => "Stok tidak boleh minus (stok sekarang {$baris->stok})."]);
                }

                DB::table($tabel)->where('id', $baris->id)->update(['stok' => $baru]);

                Log::info('penyesuaian_stok', [
                    'oleh'         => auth()->id(),
                    'tabel'        => $tabel,
                    'item_id'      => $baris->id,
                    'stok_sebelum' => (int) $baris->stok,
                    'stok_sesudah' => $baru,
                    'alasan'       => $data['alasan'],
                    'catatan'      => $data['catatan'] ?? null,
                ]);
            });
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['penyesuaian' => PesanDb::ramah($e)]);
        }

        return redirect()->route('stok.penyesuaian.create')->with('sukses', 'Stok disesuaikan.');
    }
}
