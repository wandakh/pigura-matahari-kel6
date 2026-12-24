<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrasiTest extends TestCase
{
    use DatabaseTransactions;

    private function payload(array $override = []): array
    {
        $suffix = uniqid();

        return array_merge([
            'nama' => 'Pelanggan Baru',
            'username' => 'baru_' . $suffix,
            'email' => 'baru_' . $suffix . '@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'no_hp' => '0811111111',
            'alamat' => 'Purwokerto',
        ], $override);
    }

    public function test_registrasi_membuat_user_dan_pelanggan_terhubung(): void
    {
        $data = $this->payload();

        $this->post(route('register.store'), $data)->assertRedirect(route('beranda'));

        $user = User::where('username', $data['username'])->first();
        $this->assertNotNull($user);
        $this->assertSame($data['email'], $user->email);
        $this->assertSame('pelanggan', $user->role);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertNotNull(Pelanggan::where('user_id', $user->id)->first());
        $this->assertAuthenticatedAs($user);
    }

    public function test_username_kembar_ditolak(): void
    {
        $data = $this->payload();
        $this->post(route('register.store'), $data);
        auth()->logout();

        $this->post(route('register.store'), $this->payload(['username' => $data['username']]))
            ->assertSessionHasErrors('username');
    }

    public function test_email_wajib_valid_dan_tidak_boleh_kembar(): void
    {
        $this->post(route('register.store'), $this->payload(['email' => '']))
            ->assertSessionHasErrors('email');

        $this->post(route('register.store'), $this->payload(['email' => 'bukan-email']))
            ->assertSessionHasErrors('email');

        $data = $this->payload();
        $this->post(route('register.store'), $data)->assertRedirect(route('beranda'));
        auth()->logout();

        $this->post(route('register.store'), $this->payload(['email' => strtoupper($data['email'])]))
            ->assertSessionHasErrors('email');
    }

    public function test_konfirmasi_password_harus_sama(): void
    {
        $this->post(route('register.store'), $this->payload(['password_confirmation' => 'beda']))
            ->assertSessionHasErrors('password');
    }

    public function test_password_lemah_tanpa_angka_ditolak(): void
    {
        $this->post(route('register.store'), $this->payload([
            'password' => 'hanyahuruf',
            'password_confirmation' => 'hanyahuruf',
        ]))->assertSessionHasErrors('password');
    }

    public function test_registrasi_menolak_eskalasi_role_dan_menjaga_akun_aktif(): void
    {
        $data = $this->payload(['role' => 'pemilik']);

        $this->post(route('register.store'), $data)->assertRedirect(route('beranda'));

        $user = User::where('username', $data['username'])->firstOrFail();
        $this->assertSame('pelanggan', $user->role);
        $this->assertTrue($user->aktif);
    }
}
