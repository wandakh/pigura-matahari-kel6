<?php

namespace App\Http\Controllers;

use App\Actions\Auth\RegisterPelangganAction;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $identifier = (string) $request->validated('username');
        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        // Tabel users tidak memiliki remember_token; filter aktif = 1 menolak akun nonaktif.
        $credentials = [
            $field => $field === 'email' ? Str::lower($identifier) : $identifier,
            'password' => $request->validated('password'),
            'aktif' => 1,
        ];

        if (! Auth::attempt($credentials)) {
            Log::warning('Percobaan login gagal.', [
                'identifier' => $identifier,
                'field' => $field,
                'ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 200),
            ]);

            return back()
                ->withErrors(['username' => 'Email/username atau kata sandi salah, atau akun dinonaktifkan.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('beranda'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request, RegisterPelangganAction $registerPelanggan): RedirectResponse
    {
        $user = $registerPelanggan->handle($request->validated());

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('beranda')->with('sukses', 'Akun berhasil dibuat.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
