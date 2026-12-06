<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // View: auth.login
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        // Tabel users tidak punya kolom remember_token, jadi tanpa "remember me".
        // 'aktif' => 1: akun yang dinonaktifkan pemilik (users.aktif = 0) tidak bisa masuk.
        if (! Auth::attempt($request->only('username', 'password') + ['aktif' => 1])) {
            return back()
                ->withErrors(['username' => 'Username atau password salah, atau akun dinonaktifkan.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('beranda'));
    }

    // View: auth.register
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        // users + pelanggan harus berhasil bersama-sama, kalau salah satu gagal dua-duanya batal.
        $user = DB::transaction(function () use ($data) {
            $user = new User();
            $user->nama = $data['nama'];
            $user->username = $data['username'];
            $user->password = Hash::make($data['password']);
            $user->role = 'pelanggan';
            $user->save();

            $pelanggan = new Pelanggan();
            $pelanggan->forceFill([
                'user_id'        => $user->id,
                'sumber_info_id' => null, // dilengkapi karyawan nanti (FR19)
                'nama'           => $data['nama'],
                'jenis'          => 'individu',
                'no_hp'          => $data['no_hp'] ?? null,
                'alamat'         => $data['alamat'] ?? null,
            ])->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('beranda')->with('sukses', 'Akun berhasil dibuat.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
