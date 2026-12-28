<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DataReferensiSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Mulut ke mulut', 'Pelanggan lama', 'Google Maps', 'Instagram', 'Lainnya'] as $nama) {
            DB::table('sumber_info')->insertOrIgnore(['nama' => $nama]);
        }

        foreach (['4R', '5R', '6R', '8R', '12R'] as $ukuran) {
            DB::table('pigura_standar')->insertOrIgnore([
                'ukuran' => $ukuran,
                'harga' => 0,
                'stok' => 0,
                'batas_minimum' => 0,
            ]);
        }

        $bahanBaku = [
            ['nama' => 'Batangan fiber', 'satuan' => 'boks', 'stok' => 0, 'batas_minimum' => 3],
            ['nama' => 'Kaca', 'satuan' => 'lembar', 'stok' => 0, 'batas_minimum' => 0],
            ['nama' => 'Papan belakang', 'satuan' => 'lembar', 'stok' => 0, 'batas_minimum' => 0],
        ];
        foreach ($bahanBaku as $bahan) {
            DB::table('bahan_baku')->insertOrIgnore($bahan);
        }

        $distributor = [
            ['nama' => 'Sumber Karya Frame', 'kontak' => '+62 812-8340-484'],
            ['nama' => 'Metro 88', 'kontak' => null],
        ];
        foreach ($distributor as $dist) {
            DB::table('distributor')->insertOrIgnore($dist);
        }

        $jadwal = [
            ['tugas' => 'Isi oli kompresor', 'interval_hari' => 30],
            ['tugas' => 'Kuras air tabung kompresor', 'interval_hari' => 7],
        ];
        foreach ($jadwal as $item) {
            if (! DB::table('jadwal_perawatan')->where('tugas', $item['tugas'])->exists()) {
                DB::table('jadwal_perawatan')->insert([
                    'tugas' => $item['tugas'],
                    'interval_hari' => $item['interval_hari'],
                    'tanggal_berikutnya' => now()->addDays($item['interval_hari'])->toDateString(),
                    'aktif' => true,
                ]);
            }
        }
    }
}
