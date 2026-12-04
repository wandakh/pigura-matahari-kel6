<?php

namespace Tests\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Helper data tes bersama. Pakai bersama DatabaseTransactions:
 *   use DatabaseTransactions, BuatData;
 * Semua insert memakai DB::table supaya tidak bergantung pada $fillable model.
 */
trait BuatData
{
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

    /** Menyetel stok lewat mutasi_stok (satu-satunya jalur yang sah; trigger yang mengubah kolom stok). */
    protected function setStok(string $tabel, int $id, int $target, int $userId): void
    {
        $kolom = $tabel === 'bahan_baku' ? 'bahan_baku_id' : 'pigura_standar_id';
        $sekarang = (int) DB::table($tabel)->where('id', $id)->value('stok');

        if ($target === $sekarang) {
            return;
        }

        DB::table('mutasi_stok')->insert([
            $kolom         => $id,
            'jenis'        => $target > $sekarang ? 'masuk' : 'keluar',
            'jumlah'       => abs($target - $sekarang),
            'sumber'       => 'koreksi',
            'dicatat_oleh' => $userId,
        ]);
    }

    protected function stokSekarang(string $tabel, int $id): int
    {
        return (int) DB::table($tabel)->where('id', $id)->value('stok');
    }

    /** Pesanan custom tanpa detail (tidak menyentuh stok). Status 'diterima' dan seterusnya wajib dicatat_oleh. */
    protected function buatPesanan(int $pelangganId, array $o = []): int
    {
        return DB::table('pesanan')->insertGetId(array_merge([
            'no_nota'       => 'T-' . strtoupper(uniqid()),
            'pelanggan_id'  => $pelangganId,
            'dicatat_oleh'  => null,
            'jenis'         => 'custom',
            'asal'          => 'toko',
            'status'        => 'menunggu_konfirmasi',
            'tanggal_pesan' => today()->toDateString(),
            'total_harga'   => 100000,
        ], $o));
    }
}
