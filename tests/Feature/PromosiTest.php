<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PromosiTest extends TestCase
{
    use DatabaseTransactions;

    private function buatUser(string $role): User
    {
        return User::unguarded(fn () => User::create([
            'nama' => ucfirst($role) . ' Tes',
            'username' => 'tes_' . $role . '_' . uniqid(),
            'password' => Hash::make('password123'),
            'role' => $role,
        ]));
    }

    public function test_karyawan_tidak_boleh_kelola_promosi(): void
    {
        $this->actingAs($this->buatUser('karyawan'))
            ->get(route('crm.promosi.index'))->assertForbidden();
    }

    public function test_selesai_tidak_boleh_sebelum_mulai(): void
    {
        $this->actingAs($this->buatUser('pemilik'))
            ->post(route('crm.promosi.store'), ['judul' => 'Tes', 'mulai' => '2026-12-10', 'selesai' => '2026-12-01'])
            ->assertSessionHasErrors('selesai');
    }

    public function test_pemilik_membuat_promosi_dibuat_oleh_diisi_otomatis(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $judul = 'Promo ' . uniqid();

        $this->actingAs($pemilik)
            ->post(route('crm.promosi.store'), ['judul' => $judul, 'mulai' => '2026-12-01', 'selesai' => '2026-12-31'])
            ->assertRedirect(route('crm.promosi.index'));

        $this->assertDatabaseHas('promosi', ['judul' => $judul, 'dibuat_oleh' => $pemilik->id, 'aktif' => 1]);
    }

    public function test_promosi_aktif_hanya_yang_berlaku_hari_ini(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $dasar = ['dibuat_oleh' => $pemilik->id, 'aktif' => 1];

        $berlaku = DB::table('promosi')->insertGetId($dasar + ['judul' => 'Berlaku', 'mulai' => today()->subDay()->toDateString(), 'selesai' => today()->addDay()->toDateString()]);
        $tanpaBatas = DB::table('promosi')->insertGetId($dasar + ['judul' => 'Tanpa batas']);
        $kedaluwarsa = DB::table('promosi')->insertGetId($dasar + ['judul' => 'Lewat', 'mulai' => today()->subDays(10)->toDateString(), 'selesai' => today()->subDay()->toDateString()]);
        $nonaktif = DB::table('promosi')->insertGetId(['dibuat_oleh' => $pemilik->id, 'aktif' => 0, 'judul' => 'Mati']);

        $res = $this->actingAs($this->buatUser('pelanggan'))->get(route('crm.promosi-aktif'))->assertOk();
        $ids = $res->viewData('promosi')->pluck('id');

        $this->assertTrue($ids->contains($berlaku));
        $this->assertTrue($ids->contains($tanpaBatas));
        $this->assertFalse($ids->contains($kedaluwarsa));
        $this->assertFalse($ids->contains($nonaktif));
    }

    public function test_promosi_boleh_mengisi_tanggal_selesai_tanpa_tanggal_mulai(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $judul = 'Promo Tanpa Mulai ' . uniqid();

        $this->actingAs($pemilik)
            ->post(route('crm.promosi.store'), [
                'judul'   => $judul,
                'mulai'   => null,
                'selesai' => today()->addDays(7)->toDateString(),
            ])
            ->assertRedirect(route('crm.promosi.index'));

        $this->assertDatabaseHas('promosi', [
            'judul'   => $judul,
            'mulai'   => null,
            'selesai' => today()->addDays(7)->toDateString(),
        ]);
    }

    public function test_pemilik_simpan_aturan_potongan_persen_dan_tolak_persen_lebih_dari_100(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $judul = 'Diskon Custom ' . uniqid();

        $this->actingAs($pemilik)
            ->post(route('crm.promosi.store'), [
                'judul'          => $judul,
                'jenis_potongan' => 'persen',
                'nilai_potongan' => 120,
                'berlaku_untuk'  => 'custom',
            ])
            ->assertSessionHasErrors('nilai_potongan');

        $this->actingAs($pemilik)
            ->post(route('crm.promosi.store'), [
                'judul'          => $judul,
                'jenis_potongan' => 'persen',
                'nilai_potongan' => 15,
                'berlaku_untuk'  => 'custom',
            ])
            ->assertRedirect(route('crm.promosi.index'));

        $this->assertDatabaseHas('promosi', [
            'judul'          => $judul,
            'jenis_potongan' => 'persen',
            'nilai_potongan' => 15,
            'berlaku_untuk'  => 'custom',
        ]);
    }
}
