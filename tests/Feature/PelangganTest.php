<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PelangganTest extends TestCase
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

    private function buatPelangganDenganAkun(string $nama): User
    {
        $user = $this->buatUser('pelanggan', $nama);
        DB::table('pelanggan')->insert([
            'user_id' => $user->id, 'nama' => $nama, 'jenis' => 'individu',
        ]);

        return $user;
    }

    public function test_karyawan_mencatat_pelanggan_walk_in_tanpa_akun(): void
    {
        $nama = 'Walk-in ' . uniqid();

        $this->actingAs($this->buatUser('karyawan'))
            ->post(route('crm.pelanggan.store'), ['nama' => $nama, 'jenis' => 'individu', 'no_hp' => '0812'])
            ->assertRedirect(route('crm.pelanggan.index'));

        $this->assertDatabaseHas('pelanggan', ['nama' => $nama, 'user_id' => null]);
    }

    public function test_jenis_pelanggan_harus_valid(): void
    {
        $this->actingAs($this->buatUser('karyawan'))
            ->post(route('crm.pelanggan.store'), ['nama' => 'X', 'jenis' => 'ngawur'])
            ->assertSessionHasErrors('jenis');
    }

    public function test_pencarian_pelanggan_by_nama(): void
    {
        $kunci = 'Zzcari' . uniqid();
        DB::table('pelanggan')->insert(['nama' => $kunci, 'jenis' => 'individu']);

        $res = $this->actingAs($this->buatUser('karyawan'))
            ->get(route('crm.pelanggan.index', ['q' => $kunci]))->assertOk();

        $this->assertCount(1, $res->viewData('pelanggan')->items());
    }

    public function test_pelanggan_hanya_melihat_profil_sendiri(): void
    {
        $a = $this->buatPelangganDenganAkun('Pelanggan A ' . uniqid());
        $b = $this->buatPelangganDenganAkun('Pelanggan B ' . uniqid());

        $res = $this->actingAs($a)->get(route('crm.profil.edit'))->assertOk();

        $this->assertSame($a->id, (int) $res->viewData('pelanggan')->user_id);
        $this->assertNotSame($b->id, (int) $res->viewData('pelanggan')->user_id);
    }

    public function test_pelanggan_tidak_boleh_membuka_daftar_pelanggan(): void
    {
        $this->actingAs($this->buatUser('pelanggan'))
            ->get(route('crm.pelanggan.index'))->assertForbidden();
    }

    public function test_karyawan_tidak_boleh_kelola_sumber_info(): void
    {
        $this->actingAs($this->buatUser('karyawan'))
            ->get(route('crm.sumber-info.index'))->assertForbidden();
    }

    public function test_sumber_info_nama_kembar_ditolak(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $nama = 'Sumber ' . uniqid();

        $this->actingAs($pemilik)->post(route('crm.sumber-info.store'), ['nama' => $nama])->assertRedirect();
        $this->actingAs($pemilik)->post(route('crm.sumber-info.store'), ['nama' => $nama])
            ->assertSessionHasErrors('nama');
    }

    public function test_sumber_info_yang_dipakai_pelanggan_tidak_bisa_dihapus(): void
    {
        $sumberId = DB::table('sumber_info')->insertGetId(['nama' => 'Dipakai ' . uniqid()]);
        DB::table('pelanggan')->insert(['nama' => 'P', 'jenis' => 'individu', 'sumber_info_id' => $sumberId]);

        $this->actingAs($this->buatUser('pemilik'))
            ->delete(route('crm.sumber-info.destroy', $sumberId))
            ->assertSessionHasErrors('hapus');

        $this->assertDatabaseHas('sumber_info', ['id' => $sumberId]);
    }

    public function test_ubah_nama_pelanggan_daring_menyinkronkan_nama_user(): void
    {
        $user = $this->buatPelangganDenganAkun('Nama Lama ' . uniqid());
        $pelangganId = DB::table('pelanggan')->where('user_id', $user->id)->value('id');
        $namaBaru = 'Nama Baru ' . uniqid();

        $this->actingAs($this->buatUser('karyawan'))
            ->put(route('crm.pelanggan.update', $pelangganId), [
                'nama'  => $namaBaru,
                'jenis' => 'individu',
            ])
            ->assertRedirect(route('crm.pelanggan.index'));

        $this->assertDatabaseHas('pelanggan', ['id' => $pelangganId, 'nama' => $namaBaru]);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'nama' => $namaBaru]);
    }
}
