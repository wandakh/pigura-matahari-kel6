<?php

namespace Tests\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Helper data tes bersama. Pakai bersama DatabaseTransactions:
 *   use DatabaseTransactions, BuatData;
 * Semua insert memakai DB::table supaya tidak bergantung pada $fillable model.
 *
 * PENTING: prosedur database (sp_terima_pesanan, sp_batalkan_pesanan, sp_konfirmasi_perawatan) memakai START TRANSACTION,
 * yang otomatis meng-commit transaksi tes. Tes yang memanggilnya memanggil butuhDatabaseTes() dan hanya jalan di database *_test.
 */
trait BuatData
{
    /** Lewati tes ini kecuali berjalan di database khusus tes (nama berakhiran _test). */
    protected function butuhDatabaseTes(): void
    {
        if (! str_ends_with((string) DB::getDatabaseName(), '_test')) {
            $this->markTestSkipped('Tes ini memanggil prosedur database yang meng-commit data. Jalankan di database *_test (lihat PANDUAN-TIM.md).');
        }
    }

    protected function buatUser(string $role = 'karyawan'): User
    {
        return User::unguarded(fn () => User::create([
            'nama'     => ucfirst($role) . ' Tes',
            'username' => 'tes_' . $role . '_' . uniqid(),
            'password' => Hash::make('password123'),
            'role'     => $role,
        ]));
    }

    /** Mengembalikan id pelanggan; bila $user diberikan, pelanggan terhubung ke akun itu. */
    protected function buatPelanggan(?User $user = null, string $nama = 'Pelanggan Tes'): int
    {
        return DB::table('pelanggan')->insertGetId([
            'user_id' => $user?->id,
            'nama'    => $nama . ' ' . uniqid(),
            'jenis'   => 'individu',
        ]);
    }

    /** @return array{0:int,1:int} [model_id, warna_id] */
    protected function buatModelDenganWarna(float $harga = 50000): array
    {
        $modelId = DB::table('model_pigura')->insertGetId([
            'nama' => 'Model Tes ' . uniqid(), 'harga' => $harga, 'aktif' => 1,
        ]);
        $warnaId = DB::table('warna_pigura')->insertGetId(['model_id' => $modelId, 'nama_warna' => 'Warna Tes']);

        return [$modelId, $warnaId];
    }

    protected function idStandar(string $ukuran = '4R'): int
    {
        return DB::table('pigura_standar')->where('ukuran', $ukuran)->value('id')
            ?? DB::table('pigura_standar')->insertGetId(['ukuran' => $ukuran, 'harga' => 0, 'stok' => 0, 'batas_minimum' => 0]);
    }

    protected function idBahan(string $nama = 'Kaca'): int
    {
        return DB::table('bahan_baku')->where('nama', $nama)->value('id')
            ?? DB::table('bahan_baku')->insertGetId(['nama' => $nama, 'satuan' => 'lembar', 'stok' => 0, 'batas_minimum' => 0]);
    }

    /** Menyetel stok langsung (tabel mutasi_stok sudah tidak ada). $userId dibiarkan ada demi kompatibilitas pemanggil lama. */
    protected function setStok(string $tabel, int $id, int $target, int $userId = 0): void
    {
        DB::table($tabel)->where('id', $id)->update(['stok' => $target]);
    }

    protected function stokSekarang(string $tabel, int $id): int
    {
        return (int) DB::table($tabel)->where('id', $id)->value('stok');
    }

    /**
     * Pesanan + satu detail yang membuat total tagihan = $total (total dihitung view dari detail_pesanan, tidak ada kolom total).
     * $total = null: tanpa detail (tes yang menambah detailnya sendiri).
     * Jenis 'standar' memakai ukuran 4R, jenis 'custom' memakai panjang/lebar (aturan ck_dp_ukuran dan trigger detail).
     */
    protected function buatPesanan(int $pelangganId, array $o = [], ?float $total = 100000): int
    {
        $pesananId = DB::table('pesanan')->insertGetId(array_merge([
            'no_nota'       => 'T-' . strtoupper(uniqid()),
            'pelanggan_id'  => $pelangganId,
            'dicatat_oleh'  => null,
            'jenis'         => 'custom',
            'asal'          => 'toko',
            'status'        => 'menunggu_konfirmasi',
            'tanggal_pesan' => today()->toDateString(),
        ], $o));

        if ($total !== null) {
            [$modelId] = $this->buatModelDenganWarna();
            $standar = ($o['jenis'] ?? 'custom') === 'standar';

            DB::table('detail_pesanan')->insert([
                'pesanan_id'        => $pesananId,
                'model_id'          => $modelId,
                'pigura_standar_id' => $standar ? $this->idStandar('4R') : null,
                'panjang_cm'        => $standar ? null : 20,
                'lebar_cm'          => $standar ? null : 30,
                'jumlah'            => 1,
                'harga_satuan'      => $total,
            ]);
        }

        return $pesananId;
    }

    /** Pembayaran langsung terverifikasi (tunai, aman untuk pesanan toko). Timpa kolom lewat $o. */
    protected function buatPembayaran(int $pesananId, int $dibuatOleh, float $nominal, array $o = []): int
    {
        return DB::table('pembayaran')->insertGetId(array_merge([
            'pesanan_id'  => $pesananId,
            'jenis'       => 'dp',
            'metode'      => 'tunai',
            'nominal'     => $nominal,
            'dibuat_oleh' => $dibuatOleh,
        ], $o));
    }

    protected function buatAkunPembayaran(string $metode = 'transfer', array $o = []): int
    {
        $isi = $metode === 'transfer'
            ? ['nama_bank' => 'BCA', 'no_rekening' => '1234567890']
            : ['gambar_qris' => 'qris/contoh.png'];

        return DB::table('akun_pembayaran')->insertGetId(array_merge([
            'metode' => $metode, 'atas_nama' => 'Pigura Matahari', 'aktif' => 1,
        ], $isi, $o));
    }
}
