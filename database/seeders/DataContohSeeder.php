<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;


class DataContohSeeder extends Seeder
{
    public function run(): void
    {
        $katalog = [
            ['nama' => 'Klasik Kayu',     'deskripsi' => 'Bingkai kayu motif klasik.',     'harga' => 85000,  'warna' => ['Coklat Tua', 'Natural']],
            ['nama' => 'Minimalis Hitam', 'deskripsi' => 'Bingkai tipis gaya minimalis.', 'harga' => 65000,  'warna' => ['Hitam', 'Putih', 'Abu-abu']],
            ['nama' => 'Vintage Gold',    'deskripsi' => 'Bingkai ukir warna emas.',       'harga' => 120000, 'warna' => ['Emas', 'Perak']],
        ];

        foreach ($katalog as $m) {
            $modelId = DB::table('model_pigura')->where('nama', $m['nama'])->value('id')
                ?? DB::table('model_pigura')->insertGetId([
                    'nama' => $m['nama'],
                    'deskripsi' => $m['deskripsi'],
                    'harga' => $m['harga'],
                    'aktif' => 1,
                ]);

            foreach ($m['warna'] as $warna) {
                $ada = DB::table('warna_pigura')->where('model_id', $modelId)->where('nama_warna', $warna)->exists();
                if (! $ada) {
                    DB::table('warna_pigura')->insert(['model_id' => $modelId, 'nama_warna' => $warna]);
                }
            }
        }
        if (! DB::table('akun_pembayaran')->where('metode', 'transfer')->exists()) {
            DB::table('akun_pembayaran')->insert([
                'metode'      => 'transfer',
                'nama_bank'   => 'BCA',
                'no_rekening' => '1234567890',
                'atas_nama'   => 'Agus Haricahyono',
                'gambar_qris' => null,
                'aktif'       => 1,
            ]);
        }

        if (! DB::table('akun_pembayaran')->where('metode', 'qris')->exists()) {
            DB::table('akun_pembayaran')->insert([
                'metode'      => 'qris',
                'nama_bank'   => null,
                'no_rekening' => null,
                'atas_nama'   => 'Pigura Matahari Purwokerto',
                'gambar_qris' => 'qris/qris-contoh.png',
                'aktif'       => 1,
            ]);
        }


        $sumberId = DB::table('sumber_info')->orderBy('id')->value('id');

        if (! DB::table('pelanggan')->whereNull('user_id')->where('nama', 'Budi (Walk-in Contoh)')->exists()) {
            DB::table('pelanggan')->insert([
                'user_id' => null,
                'sumber_info_id' => $sumberId,
                'nama' => 'Budi (Walk-in Contoh)',
                'jenis' => 'individu',
                'no_hp' => '081234567890',
                'alamat' => 'Purwokerto',
            ]);
        }
        if (! DB::table('pelanggan')->whereNull('user_id')->where('nama', 'Studio Foto Contoh')->exists()) {
            DB::table('pelanggan')->insert([
                'user_id' => null,
                'sumber_info_id' => $sumberId,
                'nama' => 'Studio Foto Contoh',
                'jenis' => 'reseller',
                'no_hp' => '081298765432',
                'alamat' => 'Purwokerto',
            ]);
        }


        DB::table('distributor')
            ->where('nama', 'Sumber Karya Frame')
            ->where(fn ($q) => $q->whereNull('kontak')->orWhere('kontak', ''))
            ->update(['kontak' => '+62 812-8340-484']);

        $pemilikId = DB::table('users')->where('username', 'pemilik')->value('id');
        if ($pemilikId && ! DB::table('promosi')->where('judul', 'Diskon Awal Tahun (Contoh)')->exists()) {
            DB::table('promosi')->insert([
                'dibuat_oleh'    => $pemilikId,
                'judul'          => 'Diskon Awal Tahun (Contoh)',
                'isi'            => 'Potongan 15% khusus untuk pemesanan bingkai ukuran custom.',
                'jenis_potongan' => 'persen',
                'nilai_potongan' => 15,
                'berlaku_untuk'  => 'custom',
                'model_id'       => null,
                'mulai'          => null,
                'selesai'        => null,
                'aktif'          => 1,
            ]);
        }
    }
}
