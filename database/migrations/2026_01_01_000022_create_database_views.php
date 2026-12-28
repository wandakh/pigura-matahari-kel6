<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW v_pesanan_tagihan AS
            SELECT p.id AS pesanan_id, p.no_nota, p.status,
                   COALESCE(d.total, 0)                         AS total_harga,
                   COALESCE(b.dibayar, 0)                       AS total_dibayar,
                   COALESCE(d.total, 0) - COALESCE(b.dibayar, 0) AS sisa_tagihan
            FROM pesanan p
            LEFT JOIN (SELECT pesanan_id, SUM(jumlah * harga_satuan) AS total
                       FROM detail_pesanan GROUP BY pesanan_id) d ON d.pesanan_id = p.id
            LEFT JOIN (SELECT pesanan_id, SUM(nominal) AS dibayar
                       FROM pembayaran WHERE status = 'terverifikasi' GROUP BY pesanan_id) b ON b.pesanan_id = p.id
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW v_pemasukan_harian AS
            SELECT DATE(tanggal) AS tanggal, metode, SUM(nominal) AS pemasukan
            FROM pembayaran WHERE status = 'terverifikasi'
            GROUP BY DATE(tanggal), metode
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW v_laporan_harian AS
            SELECT t.tanggal,
                   COALESCE(m.pemasukan, 0)   AS pemasukan,
                   COALESCE(k.pengeluaran, 0) AS pengeluaran,
                   COALESCE(m.pemasukan, 0) - COALESCE(k.pengeluaran, 0) AS selisih
            FROM (SELECT DATE(tanggal) AS tanggal FROM pembayaran WHERE status = 'terverifikasi'
                  UNION
                  SELECT tanggal FROM pengeluaran) t
            LEFT JOIN (SELECT DATE(tanggal) AS tanggal, SUM(nominal) AS pemasukan
                       FROM pembayaran WHERE status = 'terverifikasi' GROUP BY DATE(tanggal)) m ON m.tanggal = t.tanggal
            LEFT JOIN (SELECT tanggal, SUM(nominal) AS pengeluaran
                       FROM pengeluaran GROUP BY tanggal) k ON k.tanggal = t.tanggal
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW v_laporan_bulanan AS
            SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan,
                   SUM(pemasukan) AS pemasukan, SUM(pengeluaran) AS pengeluaran, SUM(selisih) AS selisih
            FROM v_laporan_harian
            GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW v_stok_menipis AS
            SELECT 'bahan_baku' AS jenis, id, nama AS barang, stok, batas_minimum
            FROM bahan_baku WHERE stok <= batas_minimum
            UNION ALL
            SELECT 'pigura_standar', id, CAST(ukuran AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci, stok, batas_minimum
            FROM pigura_standar WHERE stok <= batas_minimum
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW v_pengingat_perawatan AS
            SELECT id, tugas, tanggal_berikutnya
            FROM jadwal_perawatan WHERE aktif = 1 AND tanggal_berikutnya <= CURDATE()
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW v_riwayat_harga_beli AS
            SELECT po.tanggal, dist.nama AS distributor,
                   COALESCE(b.nama, CAST(ps.ukuran AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci) AS barang,
                   d.jumlah, d.harga_kesepakatan
            FROM detail_po d
            JOIN purchase_order po ON po.id = d.po_id
            JOIN distributor dist  ON dist.id = po.distributor_id
            LEFT JOIN bahan_baku b       ON b.id = d.bahan_baku_id
            LEFT JOIN pigura_standar ps  ON ps.id = d.pigura_standar_id
            WHERE d.harga_kesepakatan IS NOT NULL
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS v_riwayat_harga_beli');
        DB::unprepared('DROP VIEW IF EXISTS v_pengingat_perawatan');
        DB::unprepared('DROP VIEW IF EXISTS v_stok_menipis');
        DB::unprepared('DROP VIEW IF EXISTS v_laporan_bulanan');
        DB::unprepared('DROP VIEW IF EXISTS v_laporan_harian');
        DB::unprepared('DROP VIEW IF EXISTS v_pemasukan_harian');
        DB::unprepared('DROP VIEW IF EXISTS v_pesanan_tagihan');
    }
};
