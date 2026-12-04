<?php

namespace Tests\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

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

    protected function setStok(string $tabel, int $id, int $target, int $userId = 0): void
    {
        DB::table($tabel)->where('id', $id)->update(['stok' => $target]);
    }

    protected function stokSekarang(string $tabel, int $id): int
    {
        return (int) DB::table($tabel)->where('id', $id)->value('stok');
    }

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
        ], $o));
    }

    protected function buatAkunPembayaran(string $metode = 'transfer', array $o = []): int
    {
        $default = $metode === 'qris'
            ? ['metode' => 'qris', 'nama_bank' => null, 'no_rekening' => null, 'atas_nama' => 'Toko Tes', 'gambar_qris' => 'qris/tes.png', 'aktif' => 1]
            : ['metode' => 'transfer', 'nama_bank' => 'BCA', 'no_rekening' => '999888777', 'atas_nama' => 'Pemilik Tes', 'gambar_qris' => null, 'aktif' => 1];

        return DB::table('akun_pembayaran')->insertGetId(array_merge($default, $o));
    }
}