<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Jadwal perawatan contoh. Aman dijalankan berulang.
 *   php artisan db:seed --class=JadwalPerawatanSeeder
 */
class JadwalPerawatanSeeder extends Seeder
{
    public function run(): void
    {
        $contoh = [
            ['tugas' => 'Isi oli mesin potong', 'interval_hari' => 30],
            ['tugas' => 'Kuras air tabung kompresor', 'interval_hari' => 7],
        ];

        foreach ($contoh as $j) {
            if (! DB::table('jadwal_perawatan')->where('tugas', $j['tugas'])->exists()) {
                DB::table('jadwal_perawatan')->insert($j + [
                    'tanggal_berikutnya' => today()->toDateString(), // langsung jatuh tempo supaya mudah dites
                    'aktif' => 1,
                ]);
            }
        }
    }
}
