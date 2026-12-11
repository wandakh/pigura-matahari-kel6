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
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfilController extends Controller
{
    // View: crm.profil.edit — $pelanggan (hanya milik akun yang login)
    public function edit()
    {
        return view('crm.profil.edit', ['pelanggan' => $this->pelangganSaya()]);
    }

    public function update(Request $request)
    {
        $pelanggan = $this->pelangganSaya();
        $user = User::findOrFail($pelanggan->user_id);

        if ($request->has('email')) {
            $emailInput = is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : $request->input('email');
            $request->merge(['email' => $emailInput === '' ? null : $emailInput]);
        }

        $emailRules = ['nullable', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)];
        if ($request->has('email') && $user->email !== null) {
            $emailRules[0] = 'required';
        }

        $data = $request->validate([
            'nama'          => ['required', 'string', 'max:100'],
            'email'         => $emailRules,
            'no_hp'         => ['nullable', 'string', 'max:20'],
            'alamat'        => ['nullable', 'string', 'max:1000'],
            'password_lama' => ['nullable', 'required_with:password', 'string', 'max:255'],
            'password'      => ['nullable', 'string', Password::min(8)->letters()->numbers(), 'max:255', 'confirmed'],
        ]);

        $ubahPassword = ! empty($data['password']);
        $emailBaru = $request->has('email') ? ($data['email'] ?? null) : $user->email;
        $ubahEmail = $request->has('email') && $emailBaru !== $user->email;

        if (($ubahPassword || $ubahEmail) && ! Hash::check((string) ($data['password_lama'] ?? ''), $user->password)) {
            Log::warning('Gagal ubah kredensial profil: kata sandi saat ini tidak sesuai.', [
                'user_id' => $user->id,
                'ubah_email' => $ubahEmail,
                'ubah_password' => $ubahPassword,
                'ip' => $request->ip(),
            ]);

            return back()
                ->withErrors(['password_lama' => 'Masukkan kata sandi saat ini dengan benar untuk mengubah email atau kata sandi.'])
                ->withInput($request->except(['password_lama', 'password', 'password_confirmation']));
        }

        DB::transaction(function () use ($pelanggan, $user, $data, $ubahPassword, $ubahEmail, $emailBaru) {
            $pelanggan->forceFill([
                'nama'   => $data['nama'],
                'no_hp'  => $data['no_hp'] ?? null,
                'alamat' => $data['alamat'] ?? null,
            ])->save();

            $user->nama = $data['nama'];
            if ($ubahEmail) {
                $user->email = $emailBaru;
            }
            if ($ubahPassword) {
                $user->password = Hash::make($data['password']);
            }
            $user->save();
        });

        if ($ubahPassword || $ubahEmail) {
            $request->session()->regenerate();
            $this->hapusSesiLain($user->id, $request->session()->getId());

            Log::info('Kredensial akun pelanggan diperbarui.', [
                'user_id' => $user->id,
                'ubah_email' => $ubahEmail,
                'ubah_password' => $ubahPassword,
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
