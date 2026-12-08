<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AkunKaryawanTest extends TestCase
{
    use DatabaseTransactions;

    private function buatUser(string $role, ?string $nama = null): User
    {
        return User::unguarded(fn () => User::create([
            'nama' => $nama ?? ucfirst($role) . ' Tes',
            'username' => 'tes_' . $role . '_' . uniqid(),
            'password' => Hash::make('password123'),
            'role' => $role,
        ]));
    }

    public function test_karyawan_tidak_boleh_kelola_akun(): void
    {
        $this->actingAs($this->buatUser('karyawan'))
            ->get(route('crm.akun-karyawan.index'))->assertForbidden();
    }

    public function test_pemilik_menambah_karyawan_dengan_password_ter_hash(): void
    {
        $username = 'kary_' . uniqid();

        $this->actingAs($this->buatUser('pemilik'))
            ->post(route('crm.akun-karyawan.store'), [
                'nama' => 'Karyawan Baru', 'username' => $username,
                'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            ])->assertRedirect(route('crm.akun-karyawan.index'));

        $user = User::where('username', $username)->firstOrFail();
        $this->assertSame('karyawan', $user->role);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_reset_password_mengganti_hash(): void
    {
        $kary = $this->buatUser('karyawan');

        $this->actingAs($this->buatUser('pemilik'))
            ->patch(route('crm.akun-karyawan.password', $kary), [
                'password' => 'barubaru123', 'password_confirmation' => 'barubaru123',
            ])->assertRedirect();

        $this->assertTrue(Hash::check('barubaru123', $kary->fresh()->password));
    }

    public function test_nonaktifkan_akun_membuat_karyawan_tidak_bisa_login_dan_bisa_diaktifkan_lagi(): void
    {
        $kary = $this->buatUser('karyawan');
        $pemilik = $this->buatUser('pemilik');

        $this->actingAs($pemilik)->patch(route('crm.akun-karyawan.aktif', $kary))->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $kary->id, 'aktif' => 0]);

        auth()->logout();
        $this->post('/login', ['username' => $kary->username, 'password' => 'password123'])->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->actingAs($pemilik)->patch(route('crm.akun-karyawan.aktif', $kary))->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $kary->id, 'aktif' => 1]);
    }

    public function test_akun_non_karyawan_tidak_bisa_disentuh_lewat_halaman_ini(): void
    {
        $pelanggan = $this->buatUser('pelanggan');

        $this->actingAs($this->buatUser('pemilik'))
            ->get(route('crm.akun-karyawan.edit', $pelanggan))->assertNotFound();
    }

    public function test_akun_yang_punya_riwayat_tidak_bisa_dihapus(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $kary = $this->buatUser('karyawan');
        DB::table('pengeluaran')->insert([
            'dicatat_oleh' => $pemilik->id, 'karyawan_id' => $kary->id, 'kategori' => 'gaji',
            'tanggal' => today()->toDateString(), 'nominal' => 1000000,
        ]);

        $this->actingAs($pemilik)
            ->delete(route('crm.akun-karyawan.destroy', $kary))
            ->assertSessionHasErrors('hapus');

        $this->assertDatabaseHas('users', ['id' => $kary->id]);
    }

    public function test_pemilik_dapat_membuka_halaman_daftar_tambah_dan_ubah_akun_karyawan(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $kary = $this->buatUser('karyawan', '000 Karyawan Tes ' . uniqid());

        $this->actingAs($pemilik)
            ->get(route('crm.akun-karyawan.index'))
            ->assertOk()
            ->assertSee($kary->nama)
            ->assertSee('@' . $kary->username);

        $this->actingAs($pemilik)
            ->get(route('crm.akun-karyawan.create'))
            ->assertOk()
            ->assertSee('Simpan Akun Karyawan');

        $this->actingAs($pemilik)
            ->get(route('crm.akun-karyawan.edit', $kary))
            ->assertOk()
            ->assertSee($kary->nama)
            ->assertSee('Reset Kata Sandi');
    }

    public function test_akun_tanpa_riwayat_bisa_dihapus(): void
    {
        $kary = $this->buatUser('karyawan');

        $this->actingAs($this->buatUser('pemilik'))
            ->delete(route('crm.akun-karyawan.destroy', $kary))->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $kary->id]);
    }
}
