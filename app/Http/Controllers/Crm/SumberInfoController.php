<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\SumberInfo;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SumberInfoController extends Controller
{
    // View: crm.sumber-info.index — $daftar (koleksi, ada pelanggan_count)
    public function index()
    {
        $daftar = SumberInfo::withCount('pelanggan')->orderBy('nama')->get();

        return view('crm.sumber-info.index', compact('daftar'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:50', 'unique:sumber_info,nama'],
        ]);

        $sumber = new SumberInfo();
        $sumber->forceFill($data)->save();

        return redirect()->route('crm.sumber-info.index')->with('sukses', 'Sumber info ditambahkan.');
    }

    // View: crm.sumber-info.edit — $sumberInfo
    public function edit(SumberInfo $sumberInfo)
    {
        return view('crm.sumber-info.edit', ['sumberInfo' => $sumberInfo]);
    }

    public function update(Request $request, SumberInfo $sumberInfo)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:50', Rule::unique('sumber_info', 'nama')->ignore($sumberInfo->id)],
        ]);

        $sumberInfo->forceFill($data)->save();

        return redirect()->route('crm.sumber-info.index')->with('sukses', 'Sumber info diperbarui.');
    }

    public function destroy(SumberInfo $sumberInfo)
    {
        try {
            $sumberInfo->delete();
        } catch (QueryException $e) {
            return back()->withErrors(['hapus' => 'Sumber info ini masih dipakai data pelanggan.']);
        }

        return back()->with('sukses', 'Sumber info dihapus.');
    }
}
