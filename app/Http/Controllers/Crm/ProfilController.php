<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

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
            'nama'          => ['required', 'string', 'max:100'],
            'no_hp'         => ['nullable', 'string', 'max:20'],
            'alamat'        => ['nullable', 'string'],
            'password_lama' => ['nullable', 'required_with:password', 'string'],
            'password'      => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $pelanggan = $this->pelangganSaya();
        $user = User::findOrFail($pelanggan->user_id);

        if (! empty($data['password']) && ! Hash::check((string) ($data['password_lama'] ?? ''), $user->password)) {
            return back()
                ->withErrors(['password_lama' => 'Kata sandi saat ini tidak sesuai.'])
                ->withInput($request->except(['password_lama', 'password', 'password_confirmation']));
        }

        DB::transaction(function () use ($pelanggan, $user, $data) {
            $pelanggan->forceFill([
                'nama'   => $data['nama'],
                'no_hp'  => $data['no_hp'] ?? null,
                'alamat' => $data['alamat'] ?? null,
            ])->save();

            $user->nama = $data['nama'];
            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
            }
            $user->save();
        });

        return redirect()->route('crm.profil.edit')->with('sukses', 'Profil diperbarui.');
    }

    private function pelangganSaya(): Pelanggan
    {
        return Pelanggan::where('user_id', auth()->id())->firstOrFail();
    }
}
