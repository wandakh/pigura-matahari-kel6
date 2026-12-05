<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use DatabaseTransactions; // semua perubahan DB di-rollback setelah tes

    private function buatUser(string $role): User
    {
        return User::unguarded(fn () => User::create([
            'nama'     => ucfirst($role) . ' Tes',
            'username' => 'tes_' . $role . '_' . uniqid(),
            'password' => Hash::make('password123'),
            'role'     => $role,
        ]));
    }

    public function test_login_berhasil_diarahkan_ke_beranda(): void
    {
        $user = $this->buatUser('karyawan');

        $this->post('/login', ['username' => $user->username, 'password' => 'password123'])
            ->assertRedirect(route('beranda'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_gagal_jika_password_salah(): void
    {
        $user = $this->buatUser('karyawan');

        $this->post('/login', ['username' => $user->username, 'password' => 'salah'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $user = $this->buatUser('karyawan');
        DB::table('users')->where('id', $user->id)->update(['aktif' => 0]);

        $this->post('/login', ['username' => $user->username, 'password' => 'password123'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_tamu_tidak_bisa_membuka_beranda(): void
    {
        $this->get(route('beranda'))->assertRedirect(route('login'));
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $user = $this->buatUser('pelanggan');

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
