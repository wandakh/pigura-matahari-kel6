-- =====================================================================
--  DATABASE SISTEM INFORMASI PIGURA MATAHARI PURWOKERTO  (VERSI FINAL)
--  Kompatibel: MySQL 8.0.16+ atau MariaDB 10.4+ (XAMPP terbaru sudah cukup)
--  Cara jalan (terminal): mysql -u root -p < pigura_matahari_schema.sql
--  phpMyAdmin: tab Import, pilih file ini (DELIMITER ditangani otomatis)
--  PERHATIAN: skrip ini MENGHAPUS database pigura_matahari lalu membuatnya ulang.
-- =====================================================================

DROP DATABASE IF EXISTS pigura_matahari;
CREATE DATABASE pigura_matahari CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pigura_matahari;

-- =====================================================================
-- 1. MODUL AKUN & CRM
-- =====================================================================

CREATE TABLE users (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama        VARCHAR(100) NOT NULL,
  username    VARCHAR(50)  NOT NULL,
  email       VARCHAR(150) NULL COMMENT 'wajib diisi saat pendaftaran pelanggan daring; dipakai untuk login alternatif',
  password    VARCHAR(255) NOT NULL COMMENT 'hash (bcrypt/argon), jangan simpan kata sandi asli',
  role        ENUM('pemilik','karyawan','pelanggan') NOT NULL,
  aktif       BOOLEAN NOT NULL DEFAULT 1,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE personal_access_tokens (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tokenable_type VARCHAR(255) NOT NULL,
  tokenable_id   BIGINT UNSIGNED NOT NULL,
  name           TEXT NOT NULL,
  token          VARCHAR(64) NOT NULL,
  abilities      TEXT NULL,
  last_used_at   TIMESTAMP NULL DEFAULT NULL,
  expires_at     TIMESTAMP NULL DEFAULT NULL,
  created_at     TIMESTAMP NULL DEFAULT NULL,
  updated_at     TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY personal_access_tokens_token_unique (token),
  KEY personal_access_tokens_tokenable_type_tokenable_id_index (tokenable_type, tokenable_id),
  KEY personal_access_tokens_expires_at_index (expires_at)
) ENGINE=InnoDB;

CREATE TABLE sumber_info (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama  VARCHAR(50) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sumber_info_nama (nama)
) ENGINE=InnoDB;

CREATE TABLE pelanggan (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id         INT UNSIGNED NULL COMMENT 'kosong bila pelanggan hanya dicatat di toko (tanpa akun)',
  sumber_info_id  INT UNSIGNED NULL,
  nama            VARCHAR(100) NOT NULL,
  jenis           ENUM('individu','institusi','reseller') NOT NULL DEFAULT 'individu',
  no_hp           VARCHAR(20)  NULL,
  alamat          TEXT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pelanggan_user (user_id),
  KEY ix_pelanggan_nama (nama),
  CONSTRAINT fk_pelanggan_user   FOREIGN KEY (user_id)        REFERENCES users (id),
  CONSTRAINT fk_pelanggan_sumber FOREIGN KEY (sumber_info_id) REFERENCES sumber_info (id)
) ENGINE=InnoDB;

CREATE TABLE model_pigura (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama        VARCHAR(100) NOT NULL,
  deskripsi   TEXT NULL,
  foto        VARCHAR(255) NULL,
  harga       DECIMAL(12,2) NOT NULL DEFAULT 0,
  aktif       BOOLEAN NOT NULL DEFAULT 1,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT ck_model_harga CHECK (harga >= 0)
) ENGINE=InnoDB;

CREATE TABLE warna_pigura (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  model_id    INT UNSIGNED NOT NULL,
  nama_warna  VARCHAR(50) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_warna_model_nama (model_id, nama_warna),
  UNIQUE KEY uq_warna_id_model (id, model_id) COMMENT 'dipakai FK gabungan dari detail_pesanan',
  CONSTRAINT fk_warna_model FOREIGN KEY (model_id) REFERENCES model_pigura (id)
) ENGINE=InnoDB;

CREATE TABLE promosi (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dibuat_oleh     INT UNSIGNED NOT NULL,
  judul           VARCHAR(150) NOT NULL,
  isi             TEXT NULL,
  jenis_potongan  ENUM('persen','nominal') NOT NULL DEFAULT 'persen',
  nilai_potongan  DECIMAL(12,2) NOT NULL DEFAULT 0,
  berlaku_untuk   ENUM('semua','standar','custom') NOT NULL DEFAULT 'semua',
  model_id        INT UNSIGNED NULL COMMENT 'kosong bila berlaku untuk semua model pigura',
  mulai           DATE NULL,
  selesai         DATE NULL,
  aktif           BOOLEAN NOT NULL DEFAULT 1,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_promosi_user  FOREIGN KEY (dibuat_oleh) REFERENCES users (id),
  CONSTRAINT fk_promosi_model FOREIGN KEY (model_id)    REFERENCES model_pigura (id) ON DELETE SET NULL,
  CONSTRAINT ck_promosi_tanggal CHECK (mulai IS NULL OR selesai IS NULL OR selesai >= mulai),
  CONSTRAINT ck_promosi_nilai   CHECK (nilai_potongan >= 0 AND (jenis_potongan <> 'persen' OR nilai_potongan <= 100))
) ENGINE=InnoDB;

-- =====================================================================
-- 2. MODUL STOK & PENGADAAN (bagian stok)
-- =====================================================================

CREATE TABLE pigura_standar (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ukuran         ENUM('4R','5R','6R','8R','12R') NOT NULL,
  harga          DECIMAL(12,2) NOT NULL DEFAULT 0,
  stok           INT NOT NULL DEFAULT 0,
  batas_minimum  INT NOT NULL DEFAULT 0,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pigura_standar_ukuran (ukuran),
  CONSTRAINT ck_pstd_harga CHECK (harga >= 0),
  CONSTRAINT ck_pstd_stok  CHECK (stok >= 0),
  CONSTRAINT ck_pstd_batas CHECK (batas_minimum >= 0)
) ENGINE=InnoDB;

CREATE TABLE bahan_baku (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama           VARCHAR(100) NOT NULL,
  satuan         VARCHAR(20)  NOT NULL,
  stok           INT NOT NULL DEFAULT 0,
  batas_minimum  INT NOT NULL DEFAULT 0,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bahan_nama (nama),
  CONSTRAINT ck_bahan_stok  CHECK (stok >= 0),
  CONSTRAINT ck_bahan_batas CHECK (batas_minimum >= 0)
) ENGINE=InnoDB;

-- =====================================================================
-- 3. MODUL PESANAN & PEMBAYARAN
-- =====================================================================

CREATE TABLE pesanan (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_nota            VARCHAR(30) NOT NULL COMMENT 'dibuat aplikasi, contoh PM-20261204-0001; tidak boleh kembar',
  pelanggan_id       INT UNSIGNED NOT NULL,
  promosi_id         INT UNSIGNED NULL COMMENT 'promosi yang dipakai saat memesan (opsional)',
  dicatat_oleh       INT UNSIGNED NULL COMMENT 'karyawan yang mencatat/mengonfirmasi; kosong untuk pengajuan daring yang belum dikonfirmasi',
  jenis              ENUM('standar','custom') NOT NULL,
  asal               ENUM('toko','daring') NOT NULL,
  status             ENUM('menunggu_konfirmasi','diterima','menunggu_bahan','dikerjakan','selesai','diambil_diantar','dibatalkan')
                     NOT NULL DEFAULT 'menunggu_konfirmasi',
  tanggal_pesan      DATE NOT NULL,
  target_selesai     DATE NULL,
  catatan_khusus     TEXT NULL,
  kontak_dihubungi   VARCHAR(20) NULL COMMENT 'kontak untuk dihubungi saat bahan siap',
  metode_penyerahan  ENUM('diambil','diantar') NULL,
  tgl_penyerahan     DATETIME NULL,
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pesanan_nota (no_nota),
  KEY ix_pesanan_status (status),
  KEY ix_pesanan_tanggal (tanggal_pesan),
  KEY ix_pesanan_pelanggan (pelanggan_id),
  CONSTRAINT fk_pesanan_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES pelanggan (id),
  CONSTRAINT fk_pesanan_promosi   FOREIGN KEY (promosi_id)   REFERENCES promosi (id) ON DELETE SET NULL,
  CONSTRAINT fk_pesanan_user      FOREIGN KEY (dicatat_oleh) REFERENCES users (id),
  CONSTRAINT ck_pesanan_target    CHECK (target_selesai IS NULL OR target_selesai >= tanggal_pesan)
) ENGINE=InnoDB;

CREATE TABLE detail_pesanan (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id         INT UNSIGNED NOT NULL,
  model_id           INT UNSIGNED NOT NULL,
  warna_id           INT UNSIGNED NULL,
  pigura_standar_id  INT UNSIGNED NULL COMMENT 'terisi untuk pesanan standar; kosong untuk custom',
  jenis_bingkai      VARCHAR(50) NULL,
  panjang_cm         DECIMAL(6,1) NULL COMMENT 'wajib untuk custom',
  lebar_cm           DECIMAL(6,1) NULL COMMENT 'wajib untuk custom',
  jumlah             INT NOT NULL DEFAULT 1,
  harga_satuan       DECIMAL(12,2) NOT NULL COMMENT 'harga saat pesanan dibuat (snapshot), tidak ikut berubah bila katalog berubah',
  PRIMARY KEY (id),
  KEY ix_detail_pesanan_pesanan (pesanan_id),
  CONSTRAINT fk_dp_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id) ON DELETE CASCADE,
  CONSTRAINT fk_dp_model   FOREIGN KEY (model_id)   REFERENCES model_pigura (id),
  CONSTRAINT fk_dp_warna   FOREIGN KEY (warna_id, model_id) REFERENCES warna_pigura (id, model_id),
  CONSTRAINT fk_dp_standar FOREIGN KEY (pigura_standar_id) REFERENCES pigura_standar (id),
  CONSTRAINT ck_dp_jumlah  CHECK (jumlah > 0),
  CONSTRAINT ck_dp_harga   CHECK (harga_satuan >= 0),
  CONSTRAINT ck_dp_ukuran  CHECK (
       (pigura_standar_id IS NOT NULL AND panjang_cm IS NULL AND lebar_cm IS NULL)
    OR (pigura_standar_id IS NULL AND panjang_cm IS NOT NULL AND lebar_cm IS NOT NULL
        AND panjang_cm > 0 AND lebar_cm > 0))
) ENGINE=InnoDB;

-- Tujuan pembayaran non-tunai yang ditampilkan ke pelanggan (rekening bank dan QRIS statis toko)
CREATE TABLE akun_pembayaran (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  metode       ENUM('transfer','qris') NOT NULL,
  nama_bank    VARCHAR(50)  NULL,
  no_rekening  VARCHAR(30)  NULL,
  atas_nama    VARCHAR(100) NOT NULL,
  gambar_qris  VARCHAR(255) NULL COMMENT 'path gambar QRIS statis toko',
  aktif        BOOLEAN NOT NULL DEFAULT 1,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT ck_akun_isi CHECK (
       (metode = 'transfer' AND nama_bank IS NOT NULL AND no_rekening IS NOT NULL)
    OR (metode = 'qris'     AND gambar_qris IS NOT NULL))
) ENGINE=InnoDB;

CREATE TABLE pembayaran (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id          INT UNSIGNED NOT NULL,
  jenis               ENUM('dp','pelunasan') NOT NULL,
  metode              ENUM('tunai','transfer','qris') NOT NULL,
  nominal             DECIMAL(12,2) NOT NULL,
  tanggal             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status              ENUM('menunggu_verifikasi','terverifikasi','ditolak') NOT NULL DEFAULT 'terverifikasi'
                      COMMENT 'pesanan toko langsung terverifikasi; pembayaran daring menunggu cek Karyawan',
  akun_pembayaran_id  INT UNSIGNED NULL COMMENT 'rekening/QRIS tujuan; kosong untuk tunai',
  bukti_path          VARCHAR(255) NULL COMMENT 'foto bukti transfer/QRIS dari pelanggan',
  no_referensi        VARCHAR(100) NULL COMMENT 'nomor referensi di mutasi rekening/notifikasi QRIS',
  dibuat_oleh         INT UNSIGNED NOT NULL COMMENT 'karyawan (toko) atau pelanggan (unggah bukti daring)',
  diverifikasi_oleh   INT UNSIGNED NULL,
  diverifikasi_pada   DATETIME NULL,
  catatan             TEXT NULL COMMENT 'alasan bila ditolak',
  created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_pembayaran_pesanan (pesanan_id),
  KEY ix_pembayaran_tanggal (tanggal),
  CONSTRAINT fk_bayar_pesanan FOREIGN KEY (pesanan_id)         REFERENCES pesanan (id),
  CONSTRAINT fk_bayar_akun    FOREIGN KEY (akun_pembayaran_id) REFERENCES akun_pembayaran (id),
  CONSTRAINT fk_bayar_dibuat  FOREIGN KEY (dibuat_oleh)        REFERENCES users (id),
  CONSTRAINT fk_bayar_verif   FOREIGN KEY (diverifikasi_oleh)  REFERENCES users (id),
  CONSTRAINT ck_bayar_nominal CHECK (nominal > 0),
  CONSTRAINT ck_bayar_tunai   CHECK (metode <> 'tunai' OR (status = 'terverifikasi' AND akun_pembayaran_id IS NULL))
) ENGINE=InnoDB;

-- =====================================================================
-- 4. MODUL STOK & PENGADAAN (bagian pembelian ke distributor)
-- =====================================================================

CREATE TABLE distributor (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama        VARCHAR(100) NOT NULL,
  kontak      VARCHAR(50)  NULL,
  alamat      TEXT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_distributor_nama (nama)
) ENGINE=InnoDB;

CREATE TABLE purchase_order (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_po                VARCHAR(30) NOT NULL,
  distributor_id       INT UNSIGNED NOT NULL,
  dibuat_oleh          INT UNSIGNED NOT NULL,
  tanggal              DATE NOT NULL,
  jadwal_kirim         DATE NULL,
  status               ENUM('draft','terkirim','dikonfirmasi','dikirim','diterima','tidak_tersedia') NOT NULL DEFAULT 'draft',
  catatan_distributor  TEXT NULL,
  created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_po_no (no_po),
  CONSTRAINT fk_po_distributor FOREIGN KEY (distributor_id) REFERENCES distributor (id),
  CONSTRAINT fk_po_user        FOREIGN KEY (dibuat_oleh)    REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE detail_po (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  po_id              INT UNSIGNED NOT NULL,
  bahan_baku_id      INT UNSIGNED NULL,
  pigura_standar_id  INT UNSIGNED NULL,
  jumlah             INT NOT NULL,
  harga_kesepakatan  DECIMAL(12,2) NULL COMMENT 'diisi setelah distributor mengonfirmasi; dasar riwayat harga beli',
  PRIMARY KEY (id),
  KEY ix_detail_po_po (po_id),
  CONSTRAINT fk_dpo_po     FOREIGN KEY (po_id)             REFERENCES purchase_order (id) ON DELETE CASCADE,
  CONSTRAINT fk_dpo_bahan  FOREIGN KEY (bahan_baku_id)     REFERENCES bahan_baku (id),
  CONSTRAINT fk_dpo_standar FOREIGN KEY (pigura_standar_id) REFERENCES pigura_standar (id),
  CONSTRAINT ck_dpo_jumlah CHECK (jumlah > 0),
  CONSTRAINT ck_dpo_harga  CHECK (harga_kesepakatan IS NULL OR harga_kesepakatan >= 0),
  CONSTRAINT ck_dpo_satu   CHECK ((bahan_baku_id IS NULL) <> (pigura_standar_id IS NULL))
) ENGINE=InnoDB;

CREATE TABLE penerimaan_barang (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  po_id           INT UNSIGNED NOT NULL,
  diterima_oleh   INT UNSIGNED NOT NULL,
  tanggal_terima  DATE NOT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_penerimaan_po (po_id),
  CONSTRAINT fk_pb_po   FOREIGN KEY (po_id)         REFERENCES purchase_order (id),
  CONSTRAINT fk_pb_user FOREIGN KEY (diterima_oleh) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE detail_penerimaan (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  penerimaan_id    INT UNSIGNED NOT NULL,
  detail_po_id     INT UNSIGNED NOT NULL,
  jumlah_diterima  INT NOT NULL,
  PRIMARY KEY (id),
  KEY ix_dpen_penerimaan (penerimaan_id),
  KEY ix_dpen_detail_po (detail_po_id),
  CONSTRAINT fk_dpen_penerimaan FOREIGN KEY (penerimaan_id) REFERENCES penerimaan_barang (id),
  CONSTRAINT fk_dpen_detail_po  FOREIGN KEY (detail_po_id)  REFERENCES detail_po (id),
  CONSTRAINT ck_dpen_jumlah CHECK (jumlah_diterima > 0)
) ENGINE=InnoDB;

-- =====================================================================
-- 5. MODUL KEUANGAN & PERAWATAN
-- =====================================================================

CREATE TABLE pengeluaran (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dicatat_oleh  INT UNSIGNED NOT NULL,
  karyawan_id   INT UNSIGNED NULL COMMENT 'penerima gaji; wajib bila kategori gaji, kosong bila bukan',
  kategori      ENUM('bahan','operasional','perawatan','gaji') NOT NULL,
  tanggal       DATE NOT NULL,
  nominal       DECIMAL(12,2) NOT NULL,
  keterangan    TEXT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_pengeluaran_tanggal (tanggal),
  CONSTRAINT fk_peng_user     FOREIGN KEY (dicatat_oleh) REFERENCES users (id),
  CONSTRAINT fk_peng_karyawan FOREIGN KEY (karyawan_id)  REFERENCES users (id),
  CONSTRAINT ck_peng_nominal  CHECK (nominal > 0),
  CONSTRAINT ck_peng_gaji     CHECK ((kategori = 'gaji' AND karyawan_id IS NOT NULL)
                                  OR (kategori <> 'gaji' AND karyawan_id IS NULL))
) ENGINE=InnoDB;

CREATE TABLE jadwal_perawatan (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tugas               VARCHAR(100) NOT NULL,
  interval_hari       INT NOT NULL,
  tanggal_berikutnya  DATE NOT NULL,
  aktif               BOOLEAN NOT NULL DEFAULT 1,
  created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT ck_jadwal_interval CHECK (interval_hari > 0)
) ENGINE=InnoDB;

CREATE TABLE riwayat_perawatan (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  jadwal_id             INT UNSIGNED NOT NULL,
  dikonfirmasi_oleh     INT UNSIGNED NOT NULL,
  tanggal_dilaksanakan  DATE NOT NULL,
  catatan               TEXT NULL,
  created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_riwayat_jadwal (jadwal_id),
  CONSTRAINT fk_rp_jadwal FOREIGN KEY (jadwal_id)         REFERENCES jadwal_perawatan (id),
  CONSTRAINT fk_rp_user   FOREIGN KEY (dikonfirmasi_oleh) REFERENCES users (id)
) ENGINE=InnoDB;

-- =====================================================================
-- 6. VIEW (laporan siap pakai, tidak menyimpan data ganda)
-- =====================================================================

-- Total, sudah dibayar (hanya yang terverifikasi), dan sisa tagihan tiap pesanan
CREATE VIEW v_pesanan_tagihan AS
SELECT p.id AS pesanan_id, p.no_nota, p.status,
       COALESCE(d.total, 0)                         AS total_harga,
       COALESCE(b.dibayar, 0)                       AS total_dibayar,
       COALESCE(d.total, 0) - COALESCE(b.dibayar, 0) AS sisa_tagihan
FROM pesanan p
LEFT JOIN (SELECT pesanan_id, SUM(jumlah * harga_satuan) AS total
           FROM detail_pesanan GROUP BY pesanan_id) d ON d.pesanan_id = p.id
LEFT JOIN (SELECT pesanan_id, SUM(nominal) AS dibayar
           FROM pembayaran WHERE status = 'terverifikasi' GROUP BY pesanan_id) b ON b.pesanan_id = p.id;

-- Pemasukan harian per metode (tunai / transfer / qris) untuk rekonsiliasi
CREATE VIEW v_pemasukan_harian AS
SELECT DATE(tanggal) AS tanggal, metode, SUM(nominal) AS pemasukan
FROM pembayaran WHERE status = 'terverifikasi'
GROUP BY DATE(tanggal), metode;

-- Laporan keuangan harian: pemasukan (DP + pelunasan) - pengeluaran
CREATE VIEW v_laporan_harian AS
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
           FROM pengeluaran GROUP BY tanggal) k ON k.tanggal = t.tanggal;

CREATE VIEW v_laporan_bulanan AS
SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan,
       SUM(pemasukan) AS pemasukan, SUM(pengeluaran) AS pengeluaran, SUM(selisih) AS selisih
FROM v_laporan_harian
GROUP BY DATE_FORMAT(tanggal, '%Y-%m');

-- Peringatan stok menipis (stok <= batas minimum), untuk dashboard
CREATE VIEW v_stok_menipis AS
SELECT 'bahan_baku' AS jenis, id, nama AS barang, stok, batas_minimum
FROM bahan_baku WHERE stok <= batas_minimum
UNION ALL
SELECT 'pigura_standar', id, CAST(ukuran AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci, stok, batas_minimum
FROM pigura_standar WHERE stok <= batas_minimum;

-- Pengingat perawatan mesin yang sudah jatuh tempo
CREATE VIEW v_pengingat_perawatan AS
SELECT id, tugas, tanggal_berikutnya
FROM jadwal_perawatan WHERE aktif = 1 AND tanggal_berikutnya <= CURDATE();

-- Riwayat harga beli (dipakai Pemilik sebelum membuat PO)
CREATE VIEW v_riwayat_harga_beli AS
SELECT po.tanggal, dist.nama AS distributor,
       COALESCE(b.nama, CAST(ps.ukuran AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci) AS barang,
       d.jumlah, d.harga_kesepakatan
FROM detail_po d
JOIN purchase_order po ON po.id = d.po_id
JOIN distributor dist  ON dist.id = po.distributor_id
LEFT JOIN bahan_baku b       ON b.id = d.bahan_baku_id
LEFT JOIN pigura_standar ps  ON ps.id = d.pigura_standar_id
WHERE d.harga_kesepakatan IS NOT NULL;

-- =====================================================================
-- 7. PROSEDUR & TRIGGER (aturan yang harus selalu benar, siapa pun aplikasinya)
-- =====================================================================

DELIMITER $$

-- Aturan pembayaran: (a) tunai hanya untuk pesanan toko, (b) total terverifikasi tidak boleh melebihi total pesanan
CREATE PROCEDURE sp_cek_pembayaran(IN p_id INT UNSIGNED, IN p_pesanan INT UNSIGNED,
                                   IN p_metode VARCHAR(10), IN p_status VARCHAR(20), IN p_nominal DECIMAL(12,2))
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
END$$

CREATE TRIGGER trg_pembayaran_bi BEFORE INSERT ON pembayaran FOR EACH ROW
BEGIN
  CALL sp_cek_pembayaran(NULL, NEW.pesanan_id, NEW.metode, NEW.status, NEW.nominal);
END$$

CREATE TRIGGER trg_pembayaran_bu BEFORE UPDATE ON pembayaran FOR EACH ROW
BEGIN
  CALL sp_cek_pembayaran(OLD.id, NEW.pesanan_id, NEW.metode, NEW.status, NEW.nominal);
END$$

-- Pesanan standar wajib memilih ukuran standar, pesanan custom tidak boleh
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
END$$

-- Penerimaan barang: harus milik PO yang sama dan tidak boleh melebihi jumlah dipesan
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
END$$

-- Stok bertambah otomatis saat barang diterima (NFR 8)
CREATE TRIGGER trg_detail_penerimaan_ai AFTER INSERT ON detail_penerimaan FOR EACH ROW
BEGIN
  UPDATE bahan_baku b JOIN detail_po d ON d.bahan_baku_id = b.id
     SET b.stok = b.stok + NEW.jumlah_diterima WHERE d.id = NEW.detail_po_id;
  UPDATE pigura_standar p JOIN detail_po d ON d.pigura_standar_id = p.id
     SET p.stok = p.stok + NEW.jumlah_diterima WHERE d.id = NEW.detail_po_id;
END$$

-- Penerimaan yang sudah tercatat tidak boleh diubah/dihapus agar stok tidak melenceng
CREATE TRIGGER trg_detail_penerimaan_bu BEFORE UPDATE ON detail_penerimaan FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penerimaan barang tidak boleh diubah; catat koreksi stok secara terpisah';
END$$

CREATE TRIGGER trg_detail_penerimaan_bd BEFORE DELETE ON detail_penerimaan FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penerimaan barang tidak boleh dihapus; catat koreksi stok secara terpisah';
END$$

-- Karyawan menerima pesanan: cek stok pigura standar, kurangi stok, ubah status (atau menunggu_bahan)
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
END$$

-- Pembatalan: stok pigura standar dikembalikan bila pesanan sudah berstatus diterima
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
END$$

-- Karyawan mengonfirmasi perawatan selesai: catat riwayat dan majukan jadwal berikutnya
CREATE PROCEDURE sp_konfirmasi_perawatan(IN p_jadwal INT UNSIGNED, IN p_karyawan INT UNSIGNED,
                                         IN p_tanggal DATE, IN p_catatan TEXT)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
  START TRANSACTION;
  INSERT INTO riwayat_perawatan (jadwal_id, dikonfirmasi_oleh, tanggal_dilaksanakan, catatan)
  VALUES (p_jadwal, p_karyawan, p_tanggal, p_catatan);
  UPDATE jadwal_perawatan SET tanggal_berikutnya = DATE_ADD(p_tanggal, INTERVAL interval_hari DAY)
   WHERE id = p_jadwal;
  COMMIT;
END$$

DELIMITER ;

-- =====================================================================
-- 8. DATA AWAL (hanya data referensi dari laporan; SESUAIKAN nilai bertanda *)
-- =====================================================================

INSERT INTO sumber_info (nama) VALUES
 ('Mulut ke mulut'), ('Pelanggan lama'), ('Google Maps'), ('Instagram'), ('Lainnya');

INSERT INTO pigura_standar (ukuran, harga, stok, batas_minimum) VALUES   -- * harga dan batas minimum diisi Pemilik
 ('4R', 0, 0, 0), ('5R', 0, 0, 0), ('6R', 0, 0, 0), ('8R', 0, 0, 0), ('12R', 0, 0, 0);

INSERT INTO bahan_baku (nama, satuan, stok, batas_minimum) VALUES        -- * satuan kaca dan papan belakang
 ('Batangan fiber', 'boks', 0, 3),                                       -- batas minimum awal 3 boks (laporan)
 ('Kaca', 'lembar', 0, 0),
 ('Papan belakang', 'lembar', 0, 0);

INSERT INTO distributor (nama, kontak) VALUES
 ('Sumber Karya Frame', '+62 812-8340-484'),
 ('Metro 88', NULL);

INSERT INTO jadwal_perawatan (tugas, interval_hari, tanggal_berikutnya) VALUES   -- * interval diatur Pemilik
 ('Isi oli kompresor', 30, DATE_ADD(CURDATE(), INTERVAL 30 DAY)),
 ('Kuras air tabung kompresor', 7, DATE_ADD(CURDATE(), INTERVAL 7 DAY));

-- Akun Pemilik, Karyawan, rekening bank, dan gambar QRIS dibuat dari aplikasi
-- (kata sandi harus di-hash oleh aplikasi, jangan diisi langsung di sini).
