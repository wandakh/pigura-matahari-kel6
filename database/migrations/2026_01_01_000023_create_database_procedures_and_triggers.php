<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // migrate:fresh tidak otomatis menghapus stored procedure di MySQL, jadi hapus dulu sebelum dibuat ulang.
        $this->dropAllObjects();

        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_cek_pembayaran(
                IN p_id INT UNSIGNED,
                IN p_pesanan INT UNSIGNED,
                IN p_metode VARCHAR(10),
                IN p_status VARCHAR(20),
                IN p_nominal DECIMAL(12,2)
            )
            BEGIN
              DECLARE v_asal  VARCHAR(10);
              DECLARE v_total DECIMAL(14,2);
              DECLARE v_bayar DECIMAL(14,2);
              SELECT asal INTO v_asal FROM pesanan WHERE id = p_pesanan;
              IF p_metode = 'tunai' AND v_asal = 'daring' THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pembayaran tunai hanya untuk pesanan offline (toko)';
              END IF;
              IF p_status = 'terverifikasi' THEN
                SELECT COALESCE(SUM(jumlah * harga_satuan), 0) INTO v_total FROM detail_pesanan WHERE pesanan_id = p_pesanan;
                SELECT COALESCE(SUM(nominal), 0) INTO v_bayar FROM pembayaran
                 WHERE pesanan_id = p_pesanan AND status = 'terverifikasi' AND id <> COALESCE(p_id, 0);
                IF v_bayar + p_nominal > v_total THEN
                  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nominal pembayaran melebihi sisa tagihan pesanan';
                END IF;
              END IF;
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_pembayaran_bi BEFORE INSERT ON pembayaran FOR EACH ROW
            BEGIN
              CALL sp_cek_pembayaran(NULL, NEW.pesanan_id, NEW.metode, NEW.status, NEW.nominal);
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_pembayaran_bu BEFORE UPDATE ON pembayaran FOR EACH ROW
            BEGIN
              CALL sp_cek_pembayaran(OLD.id, NEW.pesanan_id, NEW.metode, NEW.status, NEW.nominal);
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_detail_pesanan_bi BEFORE INSERT ON detail_pesanan FOR EACH ROW
            BEGIN
              DECLARE v_jenis VARCHAR(10);
              SELECT jenis INTO v_jenis FROM pesanan WHERE id = NEW.pesanan_id;
              IF v_jenis = 'standar' AND NEW.pigura_standar_id IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pesanan standar wajib memilih ukuran pigura standar';
              END IF;
              IF v_jenis = 'custom' AND NEW.pigura_standar_id IS NOT NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pesanan custom tidak boleh memakai ukuran pigura standar';
              END IF;
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_detail_penerimaan_bi BEFORE INSERT ON detail_penerimaan FOR EACH ROW
            BEGIN
              DECLARE v_pesan INT;
              DECLARE v_sudah INT;
              DECLARE v_po_detail INT UNSIGNED;
              DECLARE v_po_terima INT UNSIGNED;
              SELECT jumlah, po_id INTO v_pesan, v_po_detail FROM detail_po WHERE id = NEW.detail_po_id;
              SELECT po_id INTO v_po_terima FROM penerimaan_barang WHERE id = NEW.penerimaan_id;
              IF v_po_detail <> v_po_terima THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Item yang diterima bukan bagian dari PO penerimaan ini';
              END IF;
              SELECT COALESCE(SUM(jumlah_diterima), 0) INTO v_sudah FROM detail_penerimaan WHERE detail_po_id = NEW.detail_po_id;
              IF v_sudah + NEW.jumlah_diterima > v_pesan THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah diterima melebihi jumlah yang dipesan di PO';
              END IF;
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_detail_penerimaan_ai AFTER INSERT ON detail_penerimaan FOR EACH ROW
            BEGIN
              UPDATE bahan_baku b JOIN detail_po d ON d.bahan_baku_id = b.id
                 SET b.stok = b.stok + NEW.jumlah_diterima WHERE d.id = NEW.detail_po_id;
              UPDATE pigura_standar p JOIN detail_po d ON d.pigura_standar_id = p.id
                 SET p.stok = p.stok + NEW.jumlah_diterima WHERE d.id = NEW.detail_po_id;
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_detail_penerimaan_bu BEFORE UPDATE ON detail_penerimaan FOR EACH ROW
            BEGIN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penerimaan barang tidak boleh diubah; catat koreksi stok secara terpisah';
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_detail_penerimaan_bd BEFORE DELETE ON detail_penerimaan FOR EACH ROW
            BEGIN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penerimaan barang tidak boleh dihapus; catat koreksi stok secara terpisah';
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_terima_pesanan(IN p_pesanan INT UNSIGNED, IN p_karyawan INT UNSIGNED)
            BEGIN
              DECLARE v_status VARCHAR(30);
              DECLARE v_kurang INT DEFAULT 0;
              DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
              START TRANSACTION;
              SELECT status INTO v_status FROM pesanan WHERE id = p_pesanan FOR UPDATE;
              IF v_status IS NULL OR v_status NOT IN ('menunggu_konfirmasi','menunggu_bahan') THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pesanan tidak ada atau statusnya tidak bisa diterima';
              END IF;
              SELECT COUNT(*) INTO v_kurang FROM (
                SELECT p.id FROM detail_pesanan d JOIN pigura_standar p ON p.id = d.pigura_standar_id
                 WHERE d.pesanan_id = p_pesanan GROUP BY p.id, p.stok HAVING SUM(d.jumlah) > p.stok) x;
              IF v_kurang > 0 THEN
                UPDATE pesanan SET status = 'menunggu_bahan', dicatat_oleh = p_karyawan WHERE id = p_pesanan;
              ELSE
                UPDATE pigura_standar p JOIN (SELECT pigura_standar_id AS id, SUM(jumlah) AS butuh
                                                FROM detail_pesanan
                                               WHERE pesanan_id = p_pesanan AND pigura_standar_id IS NOT NULL
                                               GROUP BY pigura_standar_id) n ON n.id = p.id
                   SET p.stok = p.stok - n.butuh;
                UPDATE pesanan SET status = 'diterima', dicatat_oleh = p_karyawan WHERE id = p_pesanan;
              END IF;
              COMMIT;
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_batalkan_pesanan(IN p_pesanan INT UNSIGNED)
            BEGIN
              DECLARE v_status VARCHAR(30);
              DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
              START TRANSACTION;
              SELECT status INTO v_status FROM pesanan WHERE id = p_pesanan FOR UPDATE;
              IF v_status IS NULL OR v_status NOT IN ('menunggu_konfirmasi','menunggu_bahan','diterima') THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pesanan tidak ada atau sudah dikerjakan sehingga tidak bisa dibatalkan';
              END IF;
              IF v_status = 'diterima' THEN
                UPDATE pigura_standar p JOIN (SELECT pigura_standar_id AS id, SUM(jumlah) AS kembali
                                                FROM detail_pesanan
                                               WHERE pesanan_id = p_pesanan AND pigura_standar_id IS NOT NULL
                                               GROUP BY pigura_standar_id) n ON n.id = p.id
                   SET p.stok = p.stok + n.kembali;
              END IF;
              UPDATE pesanan SET status = 'dibatalkan' WHERE id = p_pesanan;
              COMMIT;
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_konfirmasi_perawatan(
                IN p_jadwal INT UNSIGNED,
                IN p_karyawan INT UNSIGNED,
                IN p_tanggal DATE,
                IN p_catatan TEXT
            )
            BEGIN
              DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
              START TRANSACTION;
              INSERT INTO riwayat_perawatan (jadwal_id, dikonfirmasi_oleh, tanggal_dilaksanakan, catatan)
              VALUES (p_jadwal, p_karyawan, p_tanggal, p_catatan);
              UPDATE jadwal_perawatan SET tanggal_berikutnya = DATE_ADD(p_tanggal, INTERVAL interval_hari DAY)
               WHERE id = p_jadwal;
              COMMIT;
            END
        SQL);
    }

    public function down(): void
    {
        $this->dropAllObjects();
    }

    private function dropAllObjects(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_penerimaan_bd');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_penerimaan_bu');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_penerimaan_ai');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_penerimaan_bi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_pesanan_bi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_pembayaran_bu');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_pembayaran_bi');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_konfirmasi_perawatan');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_batalkan_pesanan');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_terima_pesanan');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_cek_pembayaran');
    }
};
