<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\DetailPesanan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\PiguraStandar;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class KeamananTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    public function test_security_headers_terpasang_di_respons_web(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);

        // Respons 404 juga wajib membawa security headers (middleware global).
        $this->get('/halaman-tidak-ada-' . uniqid())
            ->assertNotFound()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_halaman_terautentikasi_mengirim_header_no_store(): void
    {
        $pelanggan = $this->buatUser('pelanggan');
        $this->buatPelanggan($pelanggan);

        $response = $this->actingAs($pelanggan)->get(route('beranda'));

        $response->assertOk();
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
    }

    public function test_bukti_pembayaran_disimpan_privat_dan_hanya_bisa_diakses_pemilik_atau_staf(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $userA = $this->buatUser('pelanggan');
        $pelangganA = $this->buatPelanggan($userA);
        $userB = $this->buatUser('pelanggan');
        $this->buatPelanggan($userB);
        $karyawan = $this->buatUser('karyawan');
        $pemilik = $this->buatUser('pemilik');
        $akun = $this->buatAkunPembayaran('transfer');

        $pesananA = $this->buatPesanan($pelangganA, [
            'asal'         => 'daring',
            'status'       => 'diterima',
            'dicatat_oleh' => $karyawan->id,
        ], 100000);

        $this->actingAs($userA)->post(route('pesanan.saya.pembayaran.store', $pesananA), [
            'jenis'              => 'pelunasan',
            'metode'             => 'transfer',
            'nominal'            => 100000,
            'akun_pembayaran_id' => $akun,
            'bukti'              => UploadedFile::fake()->image('bukti-privat.jpg', 200, 200),
        ])->assertRedirect(route('pesanan.saya.show', $pesananA));

        $bayar = Pembayaran::where('pesanan_id', $pesananA)->firstOrFail();

        // Tersimpan di disk privat (local), BUKAN public.
        Storage::disk('local')->assertExists($bayar->bukti_path);
        Storage::disk('public')->assertMissing($bayar->bukti_path);

        // Tamu ditolak -> diarahkan ke login
        auth()->logout();
        $this->get(route('pesanan.pembayaran.bukti', $bayar))->assertRedirect(route('login'));

        // Pelanggan lain (IDOR) ditolak dengan 404
        $this->actingAs($userB)
            ->get(route('pesanan.pembayaran.bukti', $bayar))
            ->assertNotFound();

        // Pemilik pesanan boleh melihat bukti miliknya sendiri
        $this->actingAs($userA)
            ->get(route('pesanan.pembayaran.bukti', $bayar))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Karyawan dan Pemilik toko boleh melihat bukti untuk verifikasi
        $this->actingAs($karyawan)
            ->get(route('pesanan.pembayaran.bukti', $bayar))
            ->assertOk();

        $this->actingAs($pemilik)
            ->get(route('pesanan.pembayaran.bukti', $bayar))
            ->assertOk();
    }

    public function test_path_traversal_pada_bukti_pembayaran_ditolak(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $pelanggan = $this->buatPelanggan();
        $akun = $this->buatAkunPembayaran('transfer');
        $pesanan = $this->buatPesanan($pelanggan, [
            'asal'         => 'daring',
            'status'       => 'diterima',
            'dicatat_oleh' => $karyawan->id,
        ], 100000);

        $bayarId = $this->buatPembayaran($pesanan, $karyawan->id, 50000, [
            'metode'             => 'transfer',
            'akun_pembayaran_id' => $akun,
            'status'             => 'menunggu_verifikasi',
            'bukti_path'         => 'bukti-pembayaran/../../.env',
        ]);

        $this->actingAs($karyawan)
            ->get(route('pesanan.pembayaran.bukti', $bayarId))
            ->assertNotFound();
    }

    public function test_pelanggan_tidak_bisa_mengakses_warna_model_nonaktif(): void
    {
        $pelanggan = $this->buatUser('pelanggan');
        $karyawan = $this->buatUser('karyawan');

        $modelId = DB::table('model_pigura')->insertGetId([
            'nama'  => 'Model Rahasia ' . uniqid(),
            'harga' => 50000,
            'aktif' => 0,
        ]);
        DB::table('warna_pigura')->insert(['model_id' => $modelId, 'nama_warna' => 'Emas']);

        $this->actingAs($pelanggan)
            ->get(route('pesanan.data.warna', $modelId))
            ->assertNotFound();

        $this->actingAs($karyawan)
            ->get(route('pesanan.data.warna', $modelId))
            ->assertOk();
    }

    public function test_kolom_sensitif_model_dilindungi_dari_mass_assignment(): void
    {
        $pesanan = new Pesanan();
        $pesanan->fill([
            'no_nota'       => 'HACK-001',
            'pelanggan_id'  => 999,
            'dicatat_oleh'  => 1,
            'asal'          => 'toko',
            'status'        => 'selesai',
            'total_harga'   => 1,
        ]);
        $this->assertNull($pesanan->no_nota);
        $this->assertNull($pesanan->pelanggan_id);
        $this->assertNull($pesanan->dicatat_oleh);
        $this->assertNull($pesanan->status);

        $pembayaran = new Pembayaran();
        $pembayaran->fill([
            'pesanan_id'        => 999,
            'status'            => 'terverifikasi',
            'bukti_path'        => 'hack.jpg',
            'dibuat_oleh'       => 1,
            'diverifikasi_oleh' => 1,
        ]);
        $this->assertNull($pembayaran->pesanan_id);
        $this->assertNull($pembayaran->status);
        $this->assertNull($pembayaran->bukti_path);
        $this->assertNull($pembayaran->diverifikasi_oleh);

        $detail = new DetailPesanan();
        $detail->fill(['pesanan_id' => 999, 'harga_satuan' => 1]);
        $this->assertNull($detail->pesanan_id);
        $this->assertNull($detail->harga_satuan);

        $pelanggan = new Pelanggan();
        $pelanggan->fill(['user_id' => 1, 'nama' => 'Uji']);
        $this->assertNull($pelanggan->user_id);

        $bahan = new BahanBaku();
        $bahan->fill(['stok' => 9999, 'nama' => 'Kayu']);
        $this->assertNull($bahan->stok);

        $standar = new PiguraStandar();
        $standar->fill(['stok' => 9999, 'ukuran' => '4R']);
        $this->assertNull($standar->stok);
        $this->assertNull($standar->ukuran);

        $po = new PurchaseOrder();
        $po->fill(['no_po' => 'HACK', 'dibuat_oleh' => 1, 'status' => 'diterima']);
        $this->assertNull($po->no_po);
        $this->assertNull($po->dibuat_oleh);
        $this->assertNull($po->status);
    }

    public function test_ubah_password_profil_meregenerasi_sesi(): void
    {
        $user = $this->buatUser('pelanggan');
        $this->buatPelanggan($user);

        $this->actingAs($user)->get(route('crm.profil.edit'))->assertOk();
        $sessionIdSebelum = session()->getId();

        $this->actingAs($user)->put(route('crm.profil.update'), [
            'nama'                  => 'Pelanggan Aman',
            'password_lama'         => 'password123',
            'password'              => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])->assertRedirect(route('crm.profil.edit'));

        $this->assertNotSame($sessionIdSebelum, session()->getId());
        $this->assertTrue(Hash::check('PasswordBaru123', $user->fresh()->password));
    }

    public function test_ubah_email_profil_wajib_verifikasi_password_lama_dan_meregenerasi_sesi(): void
    {
        $user = $this->buatUser('pelanggan');
        $emailLama = 'lama_' . uniqid() . '@example.com';
        $emailBaru = 'baru_' . uniqid() . '@example.com';
        DB::table('users')->where('id', $user->id)->update(['email' => $emailLama]);
        $user->refresh();
        $this->buatPelanggan($user);

        // Mengubah email tanpa kata sandi saat ini ditolak.
        $this->actingAs($user)->put(route('crm.profil.update'), [
            'nama'  => 'Pelanggan Aman',
            'email' => $emailBaru,
        ])->assertSessionHasErrors('password_lama');
        $this->assertSame($emailLama, $user->fresh()->email);

        // Mengubah email dengan kata sandi saat ini berhasil dan meregenerasi sesi.
        $this->actingAs($user)->get(route('crm.profil.edit'))->assertOk();
        $sessionIdSebelum = session()->getId();

        $this->actingAs($user)->put(route('crm.profil.update'), [
            'nama'          => 'Pelanggan Aman',
            'email'         => strtoupper($emailBaru),
            'password_lama' => 'password123',
        ])->assertRedirect(route('crm.profil.edit'));

        $this->assertNotSame($sessionIdSebelum, session()->getId());
        $this->assertSame($emailBaru, $user->fresh()->email);
    }

    public function test_penerimaan_barang_menolak_detail_po_milik_po_lain(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $distributorId = DB::table('distributor')->insertGetId(['nama' => 'Dist Tes ' . uniqid()]);
        $bahanId = $this->idBahan();

        $poA = DB::table('purchase_order')->insertGetId([
            'no_po'          => 'PO-A-' . uniqid(),
            'distributor_id' => $distributorId,
            'dibuat_oleh'    => $pemilik->id,
            'tanggal'        => today()->toDateString(),
            'status'         => 'dikonfirmasi',
        ]);
        $poB = DB::table('purchase_order')->insertGetId([
            'no_po'          => 'PO-B-' . uniqid(),
            'distributor_id' => $distributorId,
            'dibuat_oleh'    => $pemilik->id,
            'tanggal'        => today()->toDateString(),
            'status'         => 'dikonfirmasi',
        ]);
        $detailPoB = DB::table('detail_po')->insertGetId([
            'po_id'         => $poB,
            'bahan_baku_id' => $bahanId,
            'jumlah'        => 10,
        ]);

        $this->actingAs($pemilik)->post(route('stok.penerimaan.store'), [
            'po_id'          => $poA,
            'tanggal_terima' => today()->toDateString(),
            'items'          => [
                ['detail_po_id' => $detailPoB, 'jumlah_diterima' => 5],
            ],
        ])->assertSessionHasErrors('items');
    }

    public function test_tampilan_pesanan_daring_aman_dari_xss_payload_di_akun_pembayaran(): void
    {
        $user = $this->buatUser('pelanggan');
        $pelangganId = $this->buatPelanggan($user);
        $karyawan = $this->buatUser('karyawan');

        $xssPayload = '<img src=x onerror=alert(1)>';
        $this->buatAkunPembayaran('transfer', ['atas_nama' => $xssPayload]);

        $pesanan = $this->buatPesanan($pelangganId, [
            'asal'         => 'daring',
            'status'       => 'diterima',
            'dicatat_oleh' => $karyawan->id,
        ], 100000);

        $response = $this->actingAs($user)->get(route('pesanan.saya.show', $pesanan));

        $response->assertOk();
        $response->assertDontSee($xssPayload, false);
        $response->assertDontSee('infoBox.innerHTML', false);
    }
}
