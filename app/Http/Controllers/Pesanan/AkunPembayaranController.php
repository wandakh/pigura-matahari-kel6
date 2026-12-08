<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pesanan\AkunPembayaranRequest;
use App\Models\AkunPembayaran;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;

// Master rekening bank dan gambar QRIS statis toko (khusus pemilik — ERD Matriks 6.1).
class AkunPembayaranController extends Controller
{
    // View: pesanan.akun-pembayaran.index — $daftar (koleksi semua akun pembayaran)
    public function index()
    {
        $daftar = AkunPembayaran::orderByDesc('aktif')->orderBy('metode')->orderBy('id')->get();

        return view('pesanan.akun-pembayaran.index', compact('daftar'));
    }

    // View: pesanan.akun-pembayaran.create
    public function create()
    {
        return view('pesanan.akun-pembayaran.create');
    }

    public function store(AkunPembayaranRequest $request)
    {
        $data = $this->siapkanData($request);
        $data['aktif'] = true;

        try {
            $akun = new AkunPembayaran();
            $akun->forceFill($data)->save();
        } catch (QueryException $e) {
            if (! empty($data['gambar_qris'])) {
                Storage::disk('public')->delete($data['gambar_qris']);
            }
            return back()->withInput()->withErrors(['akun' => PesanDb::ramah($e)]);
        }

        return redirect()->route('pesanan.akun-pembayaran.index')->with('sukses', 'Akun pembayaran ditambahkan.');
    }

    // View: pesanan.akun-pembayaran.edit — $akunPembayaran
    public function edit(AkunPembayaran $akunPembayaran)
    {
        return view('pesanan.akun-pembayaran.edit', compact('akunPembayaran'));
    }

    public function update(AkunPembayaranRequest $request, AkunPembayaran $akunPembayaran)
    {
        $gambarLama = $akunPembayaran->gambar_qris;
        $data = $this->siapkanData($request, $akunPembayaran);

        try {
            $akunPembayaran->forceFill($data)->save();
        } catch (QueryException $e) {
            if (! empty($data['gambar_qris']) && $data['gambar_qris'] !== $gambarLama) {
                Storage::disk('public')->delete($data['gambar_qris']);
            }
            return back()->withInput()->withErrors(['akun' => PesanDb::ramah($e)]);
        }

        if ($gambarLama && $gambarLama !== $akunPembayaran->gambar_qris) {
            Storage::disk('public')->delete($gambarLama);
        }

        return redirect()->route('pesanan.akun-pembayaran.index')->with('sukses', 'Akun pembayaran diperbarui.');
    }

    public function toggleAktif(AkunPembayaran $akunPembayaran)
    {
        $akunPembayaran->aktif = ! $akunPembayaran->aktif;
        $akunPembayaran->save();

        return back()->with('sukses', $akunPembayaran->aktif ? 'Akun pembayaran diaktifkan.' : 'Akun pembayaran dinonaktifkan.');
    }

    /** Menjaga kolom konsisten dengan CHECK ck_akun_isi (transfer: bank+rekening; qris: gambar_qris). */
    private function siapkanData(AkunPembayaranRequest $request, ?AkunPembayaran $lama = null): array
    {
        $v = $request->validated();

        if ($v['metode'] === 'transfer') {
            return [
                'metode'      => 'transfer',
                'atas_nama'   => $v['atas_nama'],
                'nama_bank'   => $v['nama_bank'],
                'no_rekening' => $v['no_rekening'],
                'gambar_qris' => null,
            ];
        }

        $pathQris = $lama?->gambar_qris;
        if ($request->hasFile('gambar_qris')) {
            $pathQris = $request->file('gambar_qris')->store('qris', 'public');
        }

        return [
            'metode'      => 'qris',
            'atas_nama'   => $v['atas_nama'],
            'nama_bank'   => null,
            'no_rekening' => null,
            'gambar_qris' => $pathQris,
        ];
    }
}
