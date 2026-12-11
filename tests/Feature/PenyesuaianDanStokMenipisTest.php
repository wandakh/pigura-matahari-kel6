<?php

namespace Tests\Feature;

use App\Services\RestokService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PenyesuaianDanStokMenipisTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    public function test_karyawan_bisa_sesuaikan_stok_dan_stok_negatif_ditolak(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $bahan = $this->idBahan('Kaca');
        $this->setStok('bahan_baku', $bahan, 5);

        $this->actingAs($karyawan)->post(route('stok.penyesuaian.store'), [
            'jenis'   => 'bahan_baku',
            'item_id' => $bahan,
            'aksi'    => 'tambah',
            'jumlah'  => 4,
        ])->assertRedirect(route('stok.penyesuaian.create'));

        $this->assertSame(9, $this->stokSekarang('bahan_baku', $bahan));

        // Kurang melebihi stok ditolak
        $this->actingAs($karyawan)->post(route('stok.penyesuaian.store'), [
            'jenis'   => 'bahan_baku',
            'item_id' => $bahan,
            'aksi'    => 'kurang',
            'jumlah'  => 20,
        ])->assertSessionHasErrors('jumlah');

        $this->assertSame(9, $this->stokSekarang('bahan_baku', $bahan));
    }

    public function test_stok_menipis_menampilkan_item_dibawah_batas_minimum(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $bahan = $this->idBahan('Batangan fiber');
        DB::table('bahan_baku')->where('id', $bahan)->update(['stok' => 1, 'batas_minimum' => 3]);

        $res = $this->actingAs($karyawan)->get(route('stok.menipis'))->assertOk();
        $this->assertTrue($res->viewData('daftar')->contains('barang', 'Batangan fiber'));
    }

    public function test_riwayat_harga_beli_khusus_pemilik(): void
    {
        $this->actingAs($this->buatUser('karyawan'))->get(route('stok.riwayat-harga'))->assertForbidden();
        $this->actingAs($this->buatUser('pemilik'))->get(route('stok.riwayat-harga'))->assertOk();
    }

    public function test_rumus_rekomendasi_restok_target_dua_kali_batas_minimum(): void
    {
        $this->assertSame(9, RestokService::hitungRekomendasi(1, 5));
        $this->assertSame(6, RestokService::hitungRekomendasi(0, 3));
        $this->assertSame(1, RestokService::hitungRekomendasi(0, 0));
        $this->assertSame('628128340484', RestokService::formatNomorWa('+62 812-8340-484'));
    }

    public function test_pemilik_pesan_restok_wa_otomatis_membuat_po_terkirim_dan_tautan_whatsapp(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $bahan = $this->idBahan('Batangan fiber');
        $standar = $this->idStandar('4R');
        DB::table('bahan_baku')->where('id', $bahan)->update(['stok' => 1, 'batas_minimum' => 3]);
        DB::table('pigura_standar')->where('id', $standar)->update(['stok' => 2, 'batas_minimum' => 5]);

        $distId = DB::table('distributor')->where('nama', 'Sumber Karya Frame')->value('id');
        DB::table('distributor')->where('id', $distId)->update(['kontak' => '+62 812-8340-484']);

        // Halaman stok menipis pemilik menampilkan panel asisten restok WA dengan rekomendasi 2x batas minimum - stok
        $resView = $this->actingAs($pemilik)->get(route('stok.menipis'))->assertOk();
        $resView->assertSee('Asisten Restok WhatsApp')->assertSee('+62 812-8340-484');

        // Kirim pesanan restok otomatis -> membuat Draft PO + URL wa.me berisi nomor PO
        $response = $this->actingAs($pemilik)->post(route('stok.menipis.pesan-wa'), [
            'distributor_id' => $distId,
            'items'          => [
                ['jenis' => 'bahan_baku', 'id' => $bahan, 'jumlah' => 5],
                ['jenis' => 'pigura_standar', 'id' => $standar, 'jumlah' => 8],
            ],
        ]);

        $po = DB::table('purchase_order')
            ->where('dibuat_oleh', $pemilik->id)
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($po);
        $this->assertSame('draft', $po->status);
        $this->assertSame((int) $distId, (int) $po->distributor_id);
        $this->assertMatchesRegularExpression('/^PO-\d{8}-\d{3}$/', $po->no_po);
        $this->assertSame(2, DB::table('detail_po')->where('po_id', $po->id)->count());

        $response->assertRedirect(route('stok.purchase-order.show', $po->id));
        $waUrl = session('wa_restok_url');
        $this->assertIsString($waUrl);
        $this->assertStringStartsWith('https://wa.me/628128340484?text=', $waUrl);
        $this->assertStringContainsString(rawurlencode($po->no_po), $waUrl);
        $this->assertStringContainsString(rawurlencode('Batangan fiber: 5'), $waUrl);
        $this->assertStringContainsString(rawurlencode('Pigura Standar 4R: 8 pcs'), $waUrl);

        // Permintaan AJAX/JSON dari tombol "Pesan & Buka WhatsApp" mengembalikan wa_url + po_url langsung
        $jsonRes = $this->actingAs($pemilik)->postJson(route('stok.menipis.pesan-wa'), [
            'distributor_id' => $distId,
            'items'          => [
                ['jenis' => 'bahan_baku', 'id' => $bahan, 'jumlah' => 6],
            ],
        ])->assertOk()->assertJsonStructure(['no_po', 'po_url', 'wa_url']);

        $this->assertStringStartsWith('https://wa.me/628128340484?text=', (string) $jsonRes->json('wa_url'));
    }

    public function test_karyawan_tidak_boleh_mengakses_asisten_restok_wa_dan_distributor_tanpa_kontak_ditolak(): void
    {
        $karyawan = $this->buatUser('karyawan');
        $pemilik = $this->buatUser('pemilik');
        $bahan = $this->idBahan('Batangan fiber');
        DB::table('bahan_baku')->where('id', $bahan)->update(['stok' => 0, 'batas_minimum' => 3]);

        $distTanpaKontak = DB::table('distributor')->insertGetId(['nama' => 'Tanpa WA ' . uniqid(), 'kontak' => null]);

        // Karyawan hanya melihat daftar stok menipis, tanpa panel pesan WA otomatis
        $this->actingAs($karyawan)
            ->get(route('stok.menipis'))
            ->assertOk()
            ->assertDontSee('Asisten Restok WhatsApp');

        $this->actingAs($karyawan)
            ->post(route('stok.menipis.pesan-wa'), [
                'distributor_id' => $distTanpaKontak,
                'items'          => [['jenis' => 'bahan_baku', 'id' => $bahan, 'jumlah' => 6]],
            ])
            ->assertForbidden();

        // Pemilik ditolak jika memilih distributor tanpa nomor WA
        $this->actingAs($pemilik)
            ->post(route('stok.menipis.pesan-wa'), [
                'distributor_id' => $distTanpaKontak,
                'items'          => [['jenis' => 'bahan_baku', 'id' => $bahan, 'jumlah' => 6]],
            ])
            ->assertSessionHasErrors('distributor_id');
    }

    public function test_stok_menipis_menandai_barang_yang_sudah_masuk_po_berjalan(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $fiber = $this->idBahan('Batangan fiber');
        $kaca = $this->idBahan('Kaca');
        DB::table('bahan_baku')->where('id', $fiber)->update(['stok' => 0, 'batas_minimum' => 3]);
        DB::table('bahan_baku')->where('id', $kaca)->update(['stok' => 0, 'batas_minimum' => 2]);

        $distId = DB::table('distributor')->insertGetId(['nama' => 'Dist Uji ' . uniqid(), 'kontak' => '+62 812-8340-484']);
        $noPo = 'PO-CEK-' . uniqid();
        $poId = DB::table('purchase_order')->insertGetId([
            'no_po'          => $noPo,
            'distributor_id' => $distId,
            'dibuat_oleh'    => $pemilik->id,
            'tanggal'        => today()->toDateString(),
            'status'         => 'terkirim',
        ]);
        DB::table('detail_po')->insert([
            'po_id'         => $poId,
            'bahan_baku_id' => $fiber,
            'jumlah'        => 6,
        ]);

        $res = $this->actingAs($pemilik)->get(route('stok.menipis'))->assertOk();
        $res->assertSee($noPo)->assertSee('Sudah dipesan di ' . $noPo);

        $daftar = $res->viewData('daftar');
        $rowFiber = $daftar->first(fn ($x) => $x->jenis === 'bahan_baku' && (int) $x->id === $fiber);
        $rowKaca = $daftar->first(fn ($x) => $x->jenis === 'bahan_baku' && (int) $x->id === $kaca);

        $this->assertTrue($rowFiber->sedang_dipesan);
        $this->assertSame(6, $rowFiber->dalam_pesanan);
        $this->assertFalse($rowKaca->sedang_dipesan);

        // Setelah PO selesai (tidak_tersedia atau diterima), penanda sedang_dipesan otomatis hilang
        DB::table('purchase_order')->where('id', $poId)->update(['status' => 'tidak_tersedia']);
        $resSetelah = $this->actingAs($pemilik)->get(route('stok.menipis'))->assertOk();
        $rowFiberSetelah = $resSetelah->viewData('daftar')->first(fn ($x) => $x->jenis === 'bahan_baku' && (int) $x->id === $fiber);
        $this->assertFalse($rowFiberSetelah->sedang_dipesan);
    }
}
