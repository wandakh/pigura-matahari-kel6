<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HakAksesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Route sementara khusus tes, tidak ada di aplikasi sungguhan.
        Route::middleware(['web', 'auth', 'role:pemilik'])->get('/_tes/hanya-pemilik', fn () => 'ok');
        Route::middleware(['web', 'auth', 'role:pemilik,karyawan'])->get('/_tes/pemilik-karyawan', fn () => 'ok');
    }

    private function buatUser(string $role): User
    {
        return User::unguarded(fn () => User::create([
            'nama' => ucfirst($role) . ' Tes',
            'username' => 'tes_' . $role . '_' . uniqid(),
            'password' => Hash::make('password123'),
            'role' => $role,
        ]));
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/_tes/hanya-pemilik')->assertRedirect(route('login'));
    }

    public function test_pelanggan_ditolak_di_semua_route_staf(): void
    {
        $pelanggan = $this->buatUser('pelanggan');

        $this->actingAs($pelanggan)->get('/_tes/hanya-pemilik')->assertForbidden();
        $this->actingAs($pelanggan)->get('/_tes/pemilik-karyawan')->assertForbidden();
    }

    public function test_karyawan_ditolak_di_route_pemilik_tapi_boleh_di_route_bersama(): void
    {
        $karyawan = $this->buatUser('karyawan');

        $this->actingAs($karyawan)->get('/_tes/hanya-pemilik')->assertForbidden();
        $this->actingAs($karyawan)->get('/_tes/pemilik-karyawan')->assertOk();
    }

    public function test_pemilik_boleh_di_kedua_route(): void
    {
        $pemilik = $this->buatUser('pemilik');

        $this->actingAs($pemilik)->get('/_tes/hanya-pemilik')->assertOk();
        $this->actingAs($pemilik)->get('/_tes/pemilik-karyawan')->assertOk();
    }
}
