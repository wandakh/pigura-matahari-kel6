<?php

namespace Tests\Feature;

use App\Models\ModelPigura;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KatalogTest extends TestCase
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

    private function buatModel(array $o = []): int
    {
        return DB::table('model_pigura')->insertGetId(array_merge(
            ['nama' => 'Model Tes ' . uniqid(), 'harga' => 50000, 'aktif' => 1], $o
        ));
    }

    public function test_pelanggan_dan_karyawan_tidak_boleh_kelola_model(): void
    {
        $this->actingAs($this->buatUser('pelanggan'))
            ->get(route('crm.model-pigura.index'))->assertForbidden();

        $this->actingAs($this->buatUser('karyawan'))
            ->get(route('crm.model-pigura.index'))->assertForbidden();
    }

    public function test_pelanggan_boleh_lihat_katalog_yang_aktif_saja(): void
    {
        $aktif = $this->buatModel(['nama' => 'Aktif ' . uniqid()]);
        $mati = $this->buatModel(['nama' => 'Mati ' . uniqid(), 'aktif' => 0]);

        $res = $this->actingAs($this->buatUser('pelanggan'))->get(route('crm.katalog'))->assertOk();

        $ids = $res->viewData('models')->pluck('id');
        $this->assertTrue($ids->contains($aktif));
        $this->assertFalse($ids->contains($mati));
    }

    public function test_simpan_model_valid_dan_harga_negatif_ditolak(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $nama = 'Model Baru ' . uniqid();

        $this->actingAs($pemilik)
            ->post(route('crm.model-pigura.store'), ['nama' => $nama, 'harga' => -1])
            ->assertSessionHasErrors('harga');

        $this->actingAs($pemilik)
            ->post(route('crm.model-pigura.store'), ['nama' => $nama, 'harga' => 75000])
            ->assertRedirect(route('crm.model-pigura.index'));

        $this->assertDatabaseHas('model_pigura', ['nama' => $nama, 'aktif' => 1]);
    }

    public function test_toggle_aktif_tidak_menghapus_baris(): void
    {
        $id = $this->buatModel();

        $this->actingAs($this->buatUser('pemilik'))
            ->patch(route('crm.model-pigura.aktif', $id))->assertRedirect();

        $this->assertDatabaseHas('model_pigura', ['id' => $id, 'aktif' => 0]);
    }

    public function test_tambah_dan_hapus_warna_yang_belum_dipakai(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $modelId = $this->buatModel();

        $this->actingAs($pemilik)
            ->post(route('crm.model-pigura.warna.store', $modelId), ['nama_warna' => 'Biru'])
            ->assertRedirect();
        $warnaId = DB::table('warna_pigura')->where('model_id', $modelId)->value('id');
        $this->assertNotNull($warnaId);

        $this->actingAs($pemilik)
            ->delete(route('crm.model-pigura.warna.destroy', [$modelId, $warnaId]))->assertRedirect();
        $this->assertDatabaseMissing('warna_pigura', ['id' => $warnaId]);
    }

    public function test_nama_warna_tidak_boleh_kembar_dalam_satu_model(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $modelId = $this->buatModel();
        $lain = $this->buatModel();

        $this->actingAs($pemilik)->post(route('crm.model-pigura.warna.store', $modelId), ['nama_warna' => 'Biru'])->assertSessionHasNoErrors();
        $this->actingAs($pemilik)->post(route('crm.model-pigura.warna.store', $modelId), ['nama_warna' => 'Biru'])->assertSessionHasErrors('nama_warna');
        // model lain boleh punya warna dengan nama yang sama
        $this->actingAs($pemilik)->post(route('crm.model-pigura.warna.store', $lain), ['nama_warna' => 'Biru'])->assertSessionHasNoErrors();
    }

    public function test_warna_milik_model_lain_dijawab_404(): void
    {
        $modelA = $this->buatModel();
        $modelB = $this->buatModel();
        DB::table('warna_pigura')->insert(['model_id' => $modelB, 'nama_warna' => 'Merah']);
        $warnaB = DB::table('warna_pigura')->where('model_id', $modelB)->value('id');

        $this->actingAs($this->buatUser('pemilik'))
            ->get(route('crm.model-pigura.warna.edit', [$modelA, $warnaB]))->assertNotFound();
    }

    public function test_ubah_model_tanpa_upload_mempertahankan_foto_dan_upload_baru_mengganti_foto_lama(): void
    {
        Storage::fake('public');
        $pemilik = $this->buatUser('pemilik');
        $fotoAwal = UploadedFile::fake()->image('awal.jpg', 200, 200)->store('model-pigura', 'public');
        $modelId = $this->buatModel(['foto' => $fotoAwal]);

        $this->actingAs($pemilik)
            ->put(route('crm.model-pigura.update', $modelId), [
                'nama'  => 'Model Tetap Foto',
                'harga' => 60000,
            ])
            ->assertRedirect(route('crm.model-pigura.index'));

        $this->assertDatabaseHas('model_pigura', ['id' => $modelId, 'foto' => $fotoAwal]);
        Storage::disk('public')->assertExists($fotoAwal);

        $this->actingAs($pemilik)
            ->put(route('crm.model-pigura.update', $modelId), [
                'nama'  => 'Model Ganti Foto',
                'harga' => 65000,
                'foto'  => UploadedFile::fake()->image('baru.jpg', 200, 200),
            ])
            ->assertRedirect(route('crm.model-pigura.index'));

        $fotoBaru = DB::table('model_pigura')->where('id', $modelId)->value('foto');
        $this->assertNotSame($fotoAwal, $fotoBaru);
        Storage::disk('public')->assertMissing($fotoAwal);
        Storage::disk('public')->assertExists($fotoBaru);
    }

    public function test_katalog_menandai_model_yang_sedang_promo(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $modelPromo = $this->buatModel(['nama' => 'Model Promo Khusus ' . uniqid(), 'harga' => 100000]);
        $modelBiasa = $this->buatModel(['nama' => 'Model Tanpa Promo ' . uniqid(), 'harga' => 80000]);

        DB::table('promosi')->insert([
            'dibuat_oleh'    => $pemilik->id,
            'judul'          => 'Promo Uji Katalog',
            'jenis_potongan' => 'persen',
            'nilai_potongan' => 20,
            'berlaku_untuk'  => 'semua',
            'model_id'       => $modelPromo,
            'aktif'          => 1,
        ]);

        $this->actingAs($this->buatUser('pelanggan'))
            ->get(route('crm.katalog'))
            ->assertOk()
            ->assertSee('Sedang Promo')
            ->assertSee('Promo &middot; Diskon 20%', false)
            ->assertSee('Rp 80.000')
            ->assertSee('Promo Uji Katalog');
    }
}
