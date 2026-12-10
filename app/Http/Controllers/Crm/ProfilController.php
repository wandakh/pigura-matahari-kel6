<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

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
            'alamat'        => ['nullable', 'string', 'max:1000'],
            'password_lama' => ['nullable', 'required_with:password', 'string', 'max:255'],
            'password'      => ['nullable', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        $pelanggan = $this->pelangganSaya();
        $user = User::findOrFail($pelanggan->user_id);
        $ubahPassword = ! empty($data['password']);

        if ($ubahPassword && ! Hash::check((string) ($data['password_lama'] ?? ''), $user->password)) {
            Log::warning('Gagal ubah kata sandi profil: kata sandi lama tidak sesuai.', [
                'user_id' => $user->id,
                'ip' => $request->ip(),
            ]);

            return back()
                ->withErrors(['password_lama' => 'Kata sandi saat ini tidak sesuai.'])
                ->withInput($request->except(['password_lama', 'password', 'password_confirmation']));
        }

        DB::transaction(function () use ($pelanggan, $user, $data, $ubahPassword) {
            $pelanggan->forceFill([
                'nama'   => $data['nama'],
                'no_hp'  => $data['no_hp'] ?? null,
                'alamat' => $data['alamat'] ?? null,
            ])->save();

            $user->nama = $data['nama'];
            if ($ubahPassword) {
                $user->password = Hash::make($data['password']);
            }
            $user->save();
        });

        if ($ubahPassword) {
            $request->session()->regenerate();
            $this->hapusSesiLain($user->id, $request->session()->getId());

            Log::info('Kata sandi akun pelanggan diperbarui.', [
                'user_id' => $user->id,
                'ip' => $request->ip(),
            ]);
        }

        return redirect()->route('crm.profil.edit')->with('sukses', 'Profil diperbarui.');
    }

    private function hapusSesiLain(int $userId, string $currentSessionId): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $table = (string) config('session.table', 'sessions');
        if (Schema::hasTable($table)) {
            DB::table($table)
                ->where('user_id', $userId)
                ->where('id', '<>', $currentSessionId)
                ->delete();
        }
    }

    private function pelangganSaya(): Pelanggan
    {
        return Pelanggan::where('user_id', auth()->id())->firstOrFail();
    }
}
