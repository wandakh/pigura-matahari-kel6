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

    private function buatUser(string $role, ?string $email = null): User
    {
        return User::unguarded(fn () => User::create([
            'nama'     => ucfirst($role) . ' Tes',
            'username' => 'tes_' . $role . '_' . uniqid(),
            'email'    => $email,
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

    public function test_login_berhasil_menggunakan_email(): void
    {
        $email = 'pelanggan_' . uniqid() . '@example.com';
        $user = $this->buatUser('pelanggan', $email);

        $this->post('/login', ['username' => strtoupper($email), 'password' => 'password123'])
            ->assertRedirect(route('beranda'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_email_akun_nonaktif_tetap_ditolak(): void
    {
        $email = 'nonaktif_' . uniqid() . '@example.com';
        $user = $this->buatUser('pelanggan', $email);
        DB::table('users')->where('id', $user->id)->update(['aktif' => 0]);

        $this->post('/login', ['username' => $email, 'password' => 'password123'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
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

    public function test_sesi_aktif_dikeluarkan_jika_akun_dinonaktifkan(): void
    {
        $user = $this->buatUser('karyawan');
        DB::table('users')->where('id', $user->id)->update(['aktif' => 0]);

        $this->actingAs($user->fresh())
            ->get(route('beranda'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_dibatasi_rate_limiter_setelah_lima_percobaan(): void
    {
        $user = $this->buatUser('karyawan');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => $user->username, 'password' => 'salah'])
                ->assertSessionHasErrors('username');
        }

        $this->post('/login', ['username' => $user->username, 'password' => 'salah'])
            ->assertTooManyRequests();
    }

    public function test_role_tidak_bisa_diisi_lewat_mass_assignment(): void
    {
        $user = new User();
        $user->fill([
            'nama' => 'Uji',
            'username' => 'uji_' . uniqid(),
            'password' => 'rahasia123',
            'role' => 'pemilik',
        ]);

        $this->assertNull($user->role);
    }

    public function test_database_seeder_berjalan_aman_tanpa_mass_assignment_role(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['username' => 'pemilik', 'role' => 'pemilik', 'aktif' => 1]);
        $this->assertDatabaseHas('users', ['username' => 'karyawan1', 'role' => 'karyawan', 'aktif' => 1]);
        $this->assertDatabaseHas('users', [
            'username' => 'pelanggan1',
            'email' => 'pelanggan1@piguramatahari.id',
            'role' => 'pelanggan',
            'aktif' => 1,
        ]);
    }
}
