<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Keuangan\JadwalPerawatanRequest;
use App\Models\JadwalPerawatan;

// Master jadwal perawatan mesin (pemilik). Tidak ada hapus: jadwal yang punya riwayat cukup dinonaktifkan.
class JadwalPerawatanController extends Controller
{
    // View: keuangan.jadwal-perawatan.index — $jadwal (semua jadwal, urut tanggal berikutnya)
    public function index()
    {
        return view('keuangan.jadwal-perawatan.index', [
            'jadwal' => JadwalPerawatan::orderByDesc('aktif')->orderBy('tanggal_berikutnya')->get(),
        ]);
    }

    // View: keuangan.jadwal-perawatan.create
    public function create()
    {
        return view('keuangan.jadwal-perawatan.create');
    }

    public function store(JadwalPerawatanRequest $request)
    {
        $jadwal = new JadwalPerawatan();
        $jadwal->forceFill($request->validated() + ['aktif' => true])->save();

        return redirect()->route('keuangan.jadwal-perawatan.index')->with('sukses', 'Jadwal perawatan ditambahkan.');
    }

    // View: keuangan.jadwal-perawatan.edit — $jadwal
    public function edit(JadwalPerawatan $jadwal)
    {
        return view('keuangan.jadwal-perawatan.edit', compact('jadwal'));
    }

    public function update(JadwalPerawatanRequest $request, JadwalPerawatan $jadwal)
    {
        $jadwal->forceFill($request->validated())->save();

        return redirect()->route('keuangan.jadwal-perawatan.index')->with('sukses', 'Jadwal perawatan diperbarui.');
    }

    public function toggleAktif(JadwalPerawatan $jadwal)
    {
        $jadwal->aktif = ! $jadwal->aktif;
        $jadwal->save();

        return back()->with('sukses', $jadwal->aktif ? 'Jadwal diaktifkan.' : 'Jadwal dinonaktifkan.');
    }
}
