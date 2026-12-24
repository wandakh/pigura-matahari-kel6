<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class RestApiTest extends TestCase
{
    use BuatData;
    use DatabaseTransactions;

    public function test_health_endpoint_mengembalikan_status_aktif(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJson([
                'status' => true,
                'data'   => ['database' => 'terhubung'],
            ]);
    }

    public function test_login_me_dan_logout_sanctum_berhasil(): void
    {
        $user = $this->buatUser('pemilik');

        $login = $this->postJson('/api/auth/login', [
            'username' => $user->username,
            'password' => 'password123',
        ])->assertOk()->assertJsonPath('status', true);

        $token = $login->json('data.token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.username', $user->username)
            ->assertJsonPath('data.role', 'pemilik');

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('status', true);

        // Pastikan token benar-benar terhapus di tabel personal_access_tokens.
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);
    }

    public function test_login_gagal_mengembalikan_401(): void
    {
        $user = $this->buatUser('karyawan');

        $this->postJson('/api/auth/login', [
            'username' => $user->username,
            'password' => 'salah-banget',
        ])->assertStatus(401)->assertJsonPath('status', false);
    }

    public function test_register_pelanggan_mengembalikan_token_dan_profil(): void
    {
        $suffix = uniqid();
        $res = $this->postJson('/api/auth/register', [
            'nama'                  => 'Pelanggan API ' . $suffix,
            'username'              => 'apiuser_' . $suffix,
            'email'                 => 'api_' . $suffix . '@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'no_hp'                 => '081234567890',
        ]);

        $res->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user.role', 'pelanggan');

        $this->assertNotEmpty($res->json('data.token'));
        $this->assertNotNull($res->json('data.user.pelanggan.id'));
    }

    public function test_user_nonaktif_dengan_token_ditolak_403_tanpa_error_session(): void
    {
        $user = $this->buatUser('karyawan');
        $token = $user->createToken('test')->plainTextToken;

        $user->aktif = false;
        $user->save();

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertForbidden();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);
    }

    public function test_rbac_endpoint_keuangan_dan_stok(): void
    {
        $pelangganUser = $this->buatUser('pelanggan');
        $this->buatPelanggan($pelangganUser);
        $pemilik = $this->buatUser('pemilik');

        $tokenPelanggan = $pelangganUser->createToken('p')->plainTextToken;
        $tokenPemilik = $pemilik->createToken('o')->plainTextToken;

        $this->withToken($tokenPelanggan)->getJson('/api/keuangan/dashboard')->assertForbidden();
        $this->withToken($tokenPelanggan)->getJson('/api/stok/menipis')->assertForbidden();
        $this->withToken($tokenPelanggan)->getJson('/api/pelanggan')->assertForbidden();

        $this->withToken($tokenPemilik)->getJson('/api/keuangan/dashboard')
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->withToken($tokenPemilik)->getJson('/api/stok/pigura-standar')
            ->assertOk()
            ->assertJsonPath('status', true);
    }

    public function test_katalog_publik_dan_tambah_model_oleh_pemilik(): void
    {
        Storage::fake('public');

        $this->getJson('/api/katalog')
            ->assertOk()
            ->assertJsonStructure(['status', 'pesan', 'data' => ['model_pigura', 'pigura_standar', 'promosi_aktif']]);

        $pemilik = $this->buatUser('pemilik');
        $token = $pemilik->createToken('o')->plainTextToken;

        $this->withToken($token)
            ->post('/api/katalog', [
                'nama'  => 'Pigura Minimalis API ' . uniqid(),
                'harga' => 45000,
                'warna' => ['Hitam', 'Emas'],
                'foto'  => UploadedFile::fake()->image('pigura.jpg', 200, 200),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('status', true);
    }

    public function test_alur_pesanan_daring_anti_idor_dan_pembayaran_api(): void
    {
        Storage::fake('local');

        $userA = $this->buatUser('pelanggan');
        $this->buatPelanggan($userA, 'Pelanggan A');
        $userB = $this->buatUser('pelanggan');
        $this->buatPelanggan($userB, 'Pelanggan B');
        $karyawan = $this->buatUser('karyawan');

        [$modelId, $warnaId] = $this->buatModelDenganWarna(60000);
        $akunTransferId = $this->buatAkunPembayaran('transfer');

        $tokenA = $userA->createToken('a')->plainTextToken;
        $tokenB = $userB->createToken('b')->plainTextToken;
        $tokenStaf = $karyawan->createToken('s')->plainTextToken;

        // Pelanggan A buat pesanan custom daring
        $buat = $this->withToken($tokenA)->postJson('/api/pesanan', [
            'jenis' => 'custom',
            'items' => [[
                'model_id'   => $modelId,
                'warna_id'   => $warnaId,
                'panjang_cm' => 30,
                'lebar_cm'   => 40,
                'jumlah'     => 2,
            ]],
        ])->assertCreated()->assertJsonPath('data.pesanan.status', 'menunggu_konfirmasi');

        $pesananId = (int) $buat->json('data.pesanan.id');

        // Pelanggan B tidak boleh mengakses detail pesanan Pelanggan A (anti-IDOR)
        $this->withToken($tokenB)->getJson("/api/pesanan/{$pesananId}")->assertNotFound();

        // Pelanggan A boleh melihat pesanannya sendiri
        $this->withToken($tokenA)->getJson("/api/pesanan/{$pesananId}")
            ->assertOk()
            ->assertJsonPath('data.tagihan.total_harga', 120000);

        // Set status menjadi diterima agar bisa menerima bukti pembayaran tanpa memicu COMMIT SP di dalam DatabaseTransactions
        DB::table('pesanan')->where('id', $pesananId)->update(['status' => 'diterima']);

        // Pelanggan A unggah bukti DP minimal 25% (30.000) via multipart/form-data
        $bayar = $this->withToken($tokenA)->post("/api/pesanan/{$pesananId}/pembayaran", [
            'jenis'              => 'dp',
            'metode'             => 'transfer',
            'nominal'            => 50000,
            'akun_pembayaran_id' => $akunTransferId,
            'no_referensi'       => 'REF-API-' . uniqid(),
            'bukti'              => UploadedFile::fake()->image('bukti.jpg', 400, 400),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.status', 'menunggu_verifikasi');

        $pembayaranId = (int) $bayar->json('data.id');

        // Karyawan verifikasi pembayaran
        $this->withToken($tokenStaf)->postJson("/api/pembayaran/{$pembayaranId}/verifikasi", [
            'aksi' => 'terima',
        ])->assertOk()->assertJsonPath('data.status', 'terverifikasi');

        // Karyawan ubah status ke dikerjakan
        $this->withToken($tokenStaf)->patchJson("/api/pesanan/{$pesananId}/status", [
            'status' => 'dikerjakan',
        ])->assertOk()->assertJsonPath('data.status', 'dikerjakan');
    }

    public function test_pemilik_catat_pengeluaran_dan_lihat_laporan(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $token = $pemilik->createToken('o')->plainTextToken;

        $this->withToken($token)->postJson('/api/keuangan/pengeluaran', [
            'kategori'   => 'operasional',
            'tanggal'    => today()->toDateString(),
            'nominal'    => 25000,
            'keterangan' => 'Listrik toko via API',
        ])->assertCreated()->assertJsonPath('status', true);

        $this->withToken($token)->getJson('/api/keuangan/laporan')
            ->assertOk()
            ->assertJsonStructure(['status', 'pesan', 'data' => ['rentang', 'harian', 'bulanan']]);
    }
}
