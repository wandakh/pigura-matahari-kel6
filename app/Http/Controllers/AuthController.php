<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
