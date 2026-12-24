<?php

namespace App\Http\Controllers\Api;

use App\Actions\Auth\RegisterPelangganAction;
use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthApiController extends Controller
{
    use ApiResponse;

    public function login(LoginRequest $request): JsonResponse
    {
        $identifier = (string) $request->validated('username');
        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $lookup = $field === 'email' ? Str::lower($identifier) : $identifier;

        $user = User::with('pelanggan')->where($field, $lookup)->first();

        if (! $user || ! $user->aktif || ! Hash::check((string) $request->validated('password'), (string) $user->password)) {
            return $this->gagal('Email/username atau kata sandi salah, atau akun dinonaktifkan.', 401);
        }

        $namaPerangkat = trim((string) $request->input('device_name', 'postman')) ?: 'postman';
        $token = $user->createToken($namaPerangkat)->plainTextToken;

        return $this->sukses([
            'token'      => $token,
            'token_type' => 'Bearer',
            'user'       => $this->formatUser($user),
        ], 'Login berhasil.');
    }

    public function register(RegisterRequest $request, RegisterPelangganAction $registerPelanggan): JsonResponse
    {
        $user = $registerPelanggan->handle($request->validated());
        $user->load('pelanggan');

        $token = $user->createToken('register')->plainTextToken;

        return $this->sukses([
            'token'      => $token,
            'token_type' => 'Bearer',
            'user'       => $this->formatUser($user),
        ], 'Akun pelanggan berhasil didaftarkan.', 201);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('pelanggan');

        return $this->sukses($this->formatUser($user), 'Profil pengguna berhasil diambil.');
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return $this->sukses(null, 'Logout berhasil. Token saat ini telah dicabut.');
    }

    private function formatUser(User $user): array
    {
        return [
            'id'        => $user->id,
            'nama'      => $user->nama,
            'username'  => $user->username,
            'email'     => $user->email,
            'role'      => $user->role,
            'aktif'     => (bool) $user->aktif,
            'pelanggan' => $user->pelanggan ? [
                'id'     => $user->pelanggan->id,
                'nama'   => $user->pelanggan->nama,
                'jenis'  => $user->pelanggan->jenis,
                'no_hp'  => $user->pelanggan->no_hp,
                'alamat' => $user->pelanggan->alamat,
            ] : null,
        ];
    }
}
