<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfilController extends Controller
{
    // View: crm.profil.edit — $pelanggan (hanya milik akun yang login)
    public function edit()
    {
        return view('crm.profil.edit', ['pelanggan' => $this->pelangganSaya()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'nama'   => ['required', 'string', 'max:100'],
            'no_hp'  => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
        ]);

        $pelanggan = $this->pelangganSaya();

        DB::transaction(function () use ($pelanggan, $data) {
            $pelanggan->forceFill($data)->save();
            User::whereKey($pelanggan->user_id)->update(['nama' => $data['nama']]);
        });

        return redirect()->route('crm.profil.edit')->with('sukses', 'Profil diperbarui.');
    }

    private function pelangganSaya(): Pelanggan
    {
        return Pelanggan::where('user_id', auth()->id())->firstOrFail();
    }
}
