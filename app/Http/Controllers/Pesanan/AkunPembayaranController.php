<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pesanan\AkunPembayaranRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

// Rekening bank dan gambar QRIS toko yang ditampilkan ke pelanggan saat membayar (pemilik saja).
// Tidak ada hapus: akun yang pernah dipakai pembayaran cukup dinonaktifkan.
class AkunPembayaranController extends Controller
{
    // View: pesanan.akun-pembayaran.index — $daftar (semua akun)
    public function index()
    {
        return view('pesanan.akun-pembayaran.index', [
            'daftar' => DB::table('akun_pembayaran')->orderByDesc('aktif')->orderBy('metode')->orderBy('id')->get(),
        ]);
    }

    // View: pesanan.akun-pembayaran.create
    public function create()
    {
        return view('pesanan.akun-pembayaran.create');
    }

    public function store(AkunPembayaranRequest $request)
    {
        $data = $request->validated();

        DB::table('akun_pembayaran')->insert([
            'metode'      => $data['metode'],
            'atas_nama'   => $data['atas_nama'],
            'nama_bank'   => $data['metode'] === 'transfer' ? $data['nama_bank'] : null,
            'no_rekening' => $data['metode'] === 'transfer' ? $data['no_rekening'] : null,
            'gambar_qris' => $request->hasFile('gambar_qris') ? $request->file('gambar_qris')->store('qris', 'public') : null,
            'aktif'       => 1,
        ]);

        return redirect()->route('pesanan.akun-pembayaran.index')->with('sukses', 'Akun pembayaran ditambahkan.');
    }

    // View: pesanan.akun-pembayaran.edit — $akun
    public function edit(int $akun)
    {
        return view('pesanan.akun-pembayaran.edit', ['akun' => $this->cari($akun)]);
    }

    public function update(AkunPembayaranRequest $request, int $akun)
    {
        $lama = $this->cari($akun);
        $data = $request->validated();
        $gambar = $lama->gambar_qris;

        if ($request->hasFile('gambar_qris')) {
            if ($gambar) {
                Storage::disk('public')->delete($gambar);
            }
            $gambar = $request->file('gambar_qris')->store('qris', 'public');
        }

        if ($data['metode'] === 'qris' && ! $gambar) {
            throw ValidationException::withMessages(['gambar_qris' => 'Akun QRIS wajib punya gambar QRIS.']);
        }

        DB::table('akun_pembayaran')->where('id', $lama->id)->update([
            'metode'      => $data['metode'],
            'atas_nama'   => $data['atas_nama'],
            'nama_bank'   => $data['metode'] === 'transfer' ? $data['nama_bank'] : null,
            'no_rekening' => $data['metode'] === 'transfer' ? $data['no_rekening'] : null,
            'gambar_qris' => $data['metode'] === 'qris' ? $gambar : null,
        ]);

        return redirect()->route('pesanan.akun-pembayaran.index')->with('sukses', 'Akun pembayaran diperbarui.');
    }

    public function toggleAktif(int $akun)
    {
        $baris = $this->cari($akun);
        DB::table('akun_pembayaran')->where('id', $baris->id)->update(['aktif' => $baris->aktif ? 0 : 1]);

        return back()->with('sukses', $baris->aktif ? 'Akun dinonaktifkan.' : 'Akun diaktifkan.');
    }

    private function cari(int $id): object
    {
        $baris = DB::table('akun_pembayaran')->where('id', $id)->first();
        abort_unless($baris, 404);

        return $baris;
    }
}