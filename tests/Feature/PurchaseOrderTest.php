<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PurchaseOrderTest extends TestCase
{
    use DatabaseTransactions, BuatData;

    private function distributorId(): int
    {
        return DB::table('distributor')->insertGetId(['nama' => 'Distributor ' . uniqid()]);
    }

    private function buatPo(string $status = 'draft'): array
    {
        $pemilik = $this->buatUser('pemilik');
        $id = DB::table('purchase_order')->insertGetId([
            'no_po' => 'PO-T-' . uniqid(), 'distributor_id' => $this->distributorId(),
            'dibuat_oleh' => $pemilik->id, 'tanggal' => today()->toDateString(), 'status' => $status,
        ]);

        return [$pemilik, $id];
    }

    public function test_karyawan_tidak_boleh_mengelola_po(): void
    {
        $this->actingAs($this->buatUser('karyawan'))->get(route('stok.purchase-order.index'))->assertForbidden();
    }

    public function test_buat_po_draft_dengan_detail_dan_nomor_berformat(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $bahanA = $this->idBahan('Kaca');
        $bahanB = $this->idBahan('Papan belakang');

        $this->actingAs($pemilik)->post(route('stok.purchase-order.store'), [
            'distributor_id' => $this->distributorId(), 'tanggal' => today()->toDateString(),
            'items' => [
                ['bahan_baku_id' => $bahanA, 'jumlah' => 10, 'harga_kesepakatan' => 5000],
                ['bahan_baku_id' => $bahanB, 'jumlah' => 4],
            ],
        ])->assertSessionHasNoErrors();

        $po = DB::table('purchase_order')->where('dibuat_oleh', $pemilik->id)->first();
        $this->assertSame('draft', $po->status);
        $this->assertMatchesRegularExpression('/^PO-\d{8}-\d{3}$/', $po->no_po);
        $this->assertSame(2, DB::table('detail_po')->where('po_id', $po->id)->count());
    }

    public function test_po_boleh_berisi_pigura_standar(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $standar = $this->idStandar('4R');

        $this->actingAs($pemilik)->post(route('stok.purchase-order.store'), [
            'distributor_id' => $this->distributorId(), 'tanggal' => today()->toDateString(),
            'items' => [['pigura_standar_id' => $standar, 'jumlah' => 20]],
        ])->assertSessionHasNoErrors();

        $po = DB::table('purchase_order')->where('dibuat_oleh', $pemilik->id)->first();
        $detail = DB::table('detail_po')->where('po_id', $po->id)->first();
        $this->assertSame($standar, (int) $detail->pigura_standar_id);
        $this->assertNull($detail->bahan_baku_id);
    }

    public function test_item_wajib_tepat_satu_jenis_dan_tidak_boleh_kembar(): void
    {
        $pemilik = $this->buatUser('pemilik');
        $bahan = $this->idBahan('Kaca');
        $standar = $this->idStandar('4R');
        $kirim = fn (array $items) => $this->actingAs($pemilik)->post(route('stok.purchase-order.store'), [
            'distributor_id' => $this->distributorId(), 'tanggal' => today()->toDateString(), 'items' => $items,
        ]);

        $kirim([['jumlah' => 1]])->assertSessionHasErrors('items.0.bahan_baku_id');                                              // tidak memilih apa pun
        $kirim([['bahan_baku_id' => $bahan, 'pigura_standar_id' => $standar, 'jumlah' => 1]])->assertSessionHasErrors('items.0.bahan_baku_id'); // dua-duanya
        $kirim([['bahan_baku_id' => $bahan, 'jumlah' => 1], ['bahan_baku_id' => $bahan, 'jumlah' => 2]])->assertSessionHasErrors('items.1.bahan_baku_id'); // kembar
    }

    public function test_hanya_draft_yang_bisa_diubah_dan_detail_diganti(): void
    {
        [$pemilik, $id] = $this->buatPo('draft');
        $bahan = $this->idBahan('Kaca');
        DB::table('detail_po')->insert(['po_id' => $id, 'bahan_baku_id' => $bahan, 'jumlah' => 1]);
        $baru = $this->idBahan('Papan belakang');
        $distributor = DB::table('purchase_order')->where('id', $id)->value('distributor_id');

        $this->actingAs($pemilik)->put(route('stok.purchase-order.update', $id), [
            'distributor_id' => $distributor, 'tanggal' => today()->toDateString(),
            'items' => [['bahan_baku_id' => $baru, 'jumlah' => 9]],
        ])->assertSessionHasNoErrors();

        $this->assertSame([$baru], DB::table('detail_po')->where('po_id', $id)->pluck('bahan_baku_id')->map(fn ($x) => (int) $x)->all());

        DB::table('purchase_order')->where('id', $id)->update(['status' => 'terkirim']);
        $this->actingAs($pemilik)->put(route('stok.purchase-order.update', $id), [
            'distributor_id' => $distributor, 'tanggal' => today()->toDateString(),
            'items' => [['bahan_baku_id' => $baru, 'jumlah' => 1]],
        ])->assertSessionHasErrors('status');
    }

    public function test_alur_status_lengkap(): void
    {
        [$pemilik, $id] = $this->buatPo('draft');

        $this->actingAs($pemilik)->patch(route('stok.purchase-order.kirim', $id))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('purchase_order', ['id' => $id, 'status' => 'terkirim']);

        $this->actingAs($pemilik)->patch(route('stok.purchase-order.balasan', $id), [
            'hasil' => 'dikonfirmasi', 'jadwal_kirim' => today()->addDays(3)->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('purchase_order', ['id' => $id, 'status' => 'dikonfirmasi']);

        $this->actingAs($pemilik)->patch(route('stok.purchase-order.dikirim', $id))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('purchase_order', ['id' => $id, 'status' => 'dikirim']);
    }

    public function test_balasan_tidak_tersedia_wajib_catatan(): void
    {
        [$pemilik, $id] = $this->buatPo('terkirim');

        $this->actingAs($pemilik)->patch(route('stok.purchase-order.balasan', $id), ['hasil' => 'tidak_tersedia'])
            ->assertSessionHasErrors('catatan_distributor');

        $this->actingAs($pemilik)->patch(route('stok.purchase-order.balasan', $id), [
            'hasil' => 'tidak_tersedia', 'catatan_distributor' => 'Stok habis',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('purchase_order', ['id' => $id, 'status' => 'tidak_tersedia']);
    }

    public function test_transisi_status_yang_salah_ditolak(): void
    {
        [$pemilik, $id] = $this->buatPo('draft');

        $this->actingAs($pemilik)->patch(route('stok.purchase-order.dikirim', $id))->assertSessionHasErrors('status');
        $this->actingAs($pemilik)->patch(route('stok.purchase-order.balasan', $id), [
            'hasil' => 'dikonfirmasi', 'jadwal_kirim' => today()->toDateString(),
        ])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('purchase_order', ['id' => $id, 'status' => 'draft']);
    }

    public function test_konfirmasi_balasan_po_bisa_mengisi_harga_kesepakatan_untuk_riwayat_harga(): void
    {
        [$pemilik, $poId] = $this->buatPo('terkirim');
        $bahan = $this->idBahan('Kaca');
        $detailId = DB::table('detail_po')->insertGetId([
            'po_id'         => $poId,
            'bahan_baku_id' => $bahan,
            'jumlah'        => 12,
        ]);

        $this->actingAs($pemilik)->patch(route('stok.purchase-order.balasan', $poId), [
            'hasil'             => 'dikonfirmasi',
            'jadwal_kirim'      => today()->addDays(2)->toDateString(),
            'harga_kesepakatan' => [$detailId => 45000],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('purchase_order', ['id' => $poId, 'status' => 'dikonfirmasi']);
        $this->assertEquals(45000, DB::table('detail_po')->where('id', $detailId)->value('harga_kesepakatan'));
    }

    public function test_konfirmasi_parsial_menghapus_item_tidak_tersedia_dan_mencatat_alasan(): void
    {
        [$pemilik, $poId] = $this->buatPo('terkirim');
        $fiber = $this->idBahan('Batangan fiber');
        $kaca = $this->idBahan('Kaca');

        $detailFiber = DB::table('detail_po')->insertGetId([
            'po_id' => $poId, 'bahan_baku_id' => $fiber, 'jumlah' => 6,
        ]);
        $detailKaca = DB::table('detail_po')->insertGetId([
            'po_id' => $poId, 'bahan_baku_id' => $kaca, 'jumlah' => 2,
        ]);

        // Jika semua item di-uncheck pada hasil dikonfirmasi, ditolak dengan pesan jelas
        $this->actingAs($pemilik)->patch(route('stok.purchase-order.balasan', $poId), [
            'hasil'               => 'dikonfirmasi',
            'konfirmasi_per_item' => 1,
            'jadwal_kirim'        => today()->addDays(2)->toDateString(),
            'item_tersedia'       => [],
        ])->assertSessionHasErrors('item_tersedia');

        // Hanya Batangan fiber yang tersedia; Kaca kosong di distributor
        $this->actingAs($pemilik)->patch(route('stok.purchase-order.balasan', $poId), [
            'hasil'               => 'dikonfirmasi',
            'konfirmasi_per_item' => 1,
            'jadwal_kirim'        => today()->addDays(2)->toDateString(),
            'item_tersedia'       => [$detailFiber],
            'harga_kesepakatan'   => [$detailFiber => 120000, $detailKaca => 50000],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('purchase_order', ['id' => $poId, 'status' => 'dikonfirmasi']);
        $this->assertDatabaseHas('detail_po', ['id' => $detailFiber, 'harga_kesepakatan' => 120000]);
        $this->assertDatabaseMissing('detail_po', ['id' => $detailKaca]);

        $catatan = (string) DB::table('purchase_order')->where('id', $poId)->value('catatan_distributor');
        $this->assertStringContainsString('Kaca', $catatan);
    }

    public function test_hanya_draft_po_yang_bisa_dihapus(): void
    {
        [$pemilik, $draftId] = $this->buatPo('draft');
        $bahan = $this->idBahan('Kaca');
        DB::table('detail_po')->insert(['po_id' => $draftId, 'bahan_baku_id' => $bahan, 'jumlah' => 3]);

        $this->actingAs($pemilik)
            ->delete(route('stok.purchase-order.destroy', $draftId))
            ->assertRedirect(route('stok.purchase-order.index'));

        $this->assertDatabaseMissing('purchase_order', ['id' => $draftId]);
        $this->assertSame(0, DB::table('detail_po')->where('po_id', $draftId)->count());

        [, $terkirimId] = $this->buatPo('terkirim');
        $this->actingAs($pemilik)
            ->delete(route('stok.purchase-order.destroy', $terkirimId))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('purchase_order', ['id' => $terkirimId, 'status' => 'terkirim']);
    }

    public function test_halaman_buat_po_manual_menampilkan_peringatan_po_berjalan(): void
    {
        [$pemilik, $poId] = $this->buatPo('terkirim');
        $noPo = DB::table('purchase_order')->where('id', $poId)->value('no_po');
        $kaca = $this->idBahan('Kaca');
        DB::table('detail_po')->insert(['po_id' => $poId, 'bahan_baku_id' => $kaca, 'jumlah' => 4]);

        $this->actingAs($pemilik)
            ->get(route('stok.purchase-order.create'))
            ->assertOk()
            ->assertSee($noPo)
            ->assertSee('Sudah di ' . $noPo);
    }
}
