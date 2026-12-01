-- =====================================================================
-- Basis data Sistem Informasi UMKM Pigura Matahari Purwokerto
-- Kelompok 6 - Analisis Perancangan Sistem Informasi
-- Mengikuti ERD-Pigura-Matahari-Final_sinkron.docx
--   20 tabel, 29 relasi, 4 view, 4 trigger stok, 1 trigger perawatan
-- Target: MySQL 8.0.16+ (CHECK constraint aktif), InnoDB, utf8mb4
-- =====================================================================

CREATE DATABASE IF NOT EXISTS pigura_matahari
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pigura_matahari;

SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW  IF EXISTS v_sisa_tagihan, v_stok_menipis, v_omzet_harian, v_perawatan_jatuh_tempo;
DROP TABLE IF EXISTS mutasi_stok, detail_penerimaan, riwayat_perawatan, penerimaan_barang,
  detail_po, pembayaran, detail_pesanan, pengeluaran, purchase_order, pesanan, promosi,
  warna_pigura, pelanggan, jadwal_perawatan, distributor, bahan_baku, pigura_standar,
  model_pigura, sumber_info, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. Tabel induk (urutan sesuai bagian "Urutan pembuatan migration")
-- ---------------------------------------------------------------------

-- Akun & CRM
CREATE TABLE users (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama        VARCHAR(100) NOT NULL,
  username    VARCHAR(50)  NOT NULL,
  password    VARCHAR(255) NOT NULL COMMENT 'Disimpan dalam bentuk hash',
  role        ENUM('pemilik','karyawan','pelanggan') NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_users_username (username)
) ENGINE=InnoDB;

CREATE TABLE sumber_info (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama  VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_sumber_info_nama (nama)
) ENGINE=InnoDB;

CREATE TABLE model_pigura (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama       VARCHAR(100) NOT NULL,
  deskripsi  TEXT NULL,
  foto       VARCHAR(255) NULL,
  harga      DECIMAL(12,2) NOT NULL DEFAULT 0,
  aktif      BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

-- Stok & Pengadaan (tabel induk)
CREATE TABLE pigura_standar (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ukuran         ENUM('4R','5R','6R','8R','12R') NOT NULL,
  harga          DECIMAL(12,2) NOT NULL DEFAULT 0,
  stok           INT NOT NULL DEFAULT 0 COMMENT 'Berubah lewat mutasi_stok',
  batas_minimum  INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uk_pigura_standar_ukuran (ukuran),
  CONSTRAINT ck_pigura_standar_stok CHECK (stok >= 0)
) ENGINE=InnoDB;

CREATE TABLE bahan_baku (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama           VARCHAR(100) NOT NULL COMMENT 'Fiber, kaca, papan belakang',
  satuan         VARCHAR(20)  NOT NULL COMMENT 'boks, lembar',
  stok           INT NOT NULL DEFAULT 0 COMMENT 'Berubah lewat mutasi_stok',
  batas_minimum  INT NOT NULL DEFAULT 0 COMMENT 'Awal 3 untuk fiber',
  PRIMARY KEY (id),
  UNIQUE KEY uk_bahan_baku_nama (nama),
  CONSTRAINT ck_bahan_baku_stok CHECK (stok >= 0)
) ENGINE=InnoDB;

CREATE TABLE distributor (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama    VARCHAR(100) NOT NULL,
  kontak  VARCHAR(50)  NULL,
  alamat  TEXT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_distributor_nama (nama)
) ENGINE=InnoDB;

-- Keuangan & Perawatan (tabel induk)
CREATE TABLE jadwal_perawatan (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tugas               VARCHAR(150) NOT NULL COMMENT 'Isi oli, kuras air tabung kompresor',
  interval_hari       INT NOT NULL,
  tanggal_berikutnya  DATE NOT NULL,
  aktif               BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (id),
  CONSTRAINT ck_jadwal_interval CHECK (interval_hari > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. Tabel tingkat kedua
-- ---------------------------------------------------------------------

CREATE TABLE pelanggan (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id         INT UNSIGNED NULL COMMENT 'Kosong bila dicatat langsung di toko; satu akun hanya satu pelanggan',
  sumber_info_id  INT UNSIGNED NULL COMMENT 'Kosong bila pelanggan mendaftar sendiri; dilengkapi Karyawan (FR19)',
  nama            VARCHAR(100) NOT NULL,
  jenis           ENUM('individu','institusi','reseller') NOT NULL DEFAULT 'individu',
  no_hp           VARCHAR(20)  NULL,
  alamat          TEXT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_pelanggan_user (user_id),
  CONSTRAINT fk_pelanggan_user   FOREIGN KEY (user_id)        REFERENCES users(id),
  CONSTRAINT fk_pelanggan_sumber FOREIGN KEY (sumber_info_id) REFERENCES sumber_info(id)
) ENGINE=InnoDB;

CREATE TABLE warna_pigura (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  model_id    INT UNSIGNED NOT NULL,
  nama_warna  VARCHAR(50)  NOT NULL,
  PRIMARY KEY (id),
  -- dibutuhkan agar detail_pesanan bisa memakai FK gabungan (warna_id, model_id)
  UNIQUE KEY uk_warna_id_model (id, model_id),
  CONSTRAINT fk_warna_model FOREIGN KEY (model_id) REFERENCES model_pigura(id)
) ENGINE=InnoDB;

CREATE TABLE promosi (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dibuat_oleh  INT UNSIGNED NOT NULL COMMENT 'users (Pemilik)',
  judul        VARCHAR(150) NOT NULL,
  isi          TEXT NULL,
  mulai        DATE NULL,
  selesai      DATE NULL,
  aktif        BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (id),
  CONSTRAINT fk_promosi_user FOREIGN KEY (dibuat_oleh) REFERENCES users(id),
  CONSTRAINT ck_promosi_tanggal CHECK (selesai IS NULL OR mulai IS NULL OR selesai >= mulai)
) ENGINE=InnoDB;

-- Pesanan
CREATE TABLE pesanan (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_nota            VARCHAR(30) NOT NULL COMMENT 'Tidak boleh kembar (NFR 8)',
  pelanggan_id       INT UNSIGNED NOT NULL,
  dicatat_oleh       INT UNSIGNED NULL COMMENT 'Karyawan; kosong selama pengajuan daring belum dikonfirmasi',
  jenis              ENUM('standar','custom') NOT NULL,
  asal               ENUM('toko','daring') NOT NULL,
  status             ENUM('menunggu_konfirmasi','diterima','menunggu_bahan','dikerjakan','selesai','diambil_diantar','dibatalkan')
                     NOT NULL DEFAULT 'menunggu_konfirmasi',
  tanggal_pesan      DATE NOT NULL,
  target_selesai     DATE NULL,
  catatan_khusus     TEXT NULL,
  kontak_dihubungi   VARCHAR(50) NULL COMMENT 'Kontak untuk dihubungi saat bahan siap',
  total_harga        DECIMAL(12,2) NOT NULL DEFAULT 0,
  metode_penyerahan  ENUM('diambil','diantar') NULL,
  tgl_penyerahan     DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_pesanan_nota (no_nota),
  CONSTRAINT fk_pesanan_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id),
  CONSTRAINT fk_pesanan_user      FOREIGN KEY (dicatat_oleh) REFERENCES users(id),
  -- pesanan yang sudah diproses wajib punya Karyawan pencatat
  CONSTRAINT ck_pesanan_pencatat CHECK (status IN ('menunggu_konfirmasi','dibatalkan') OR dicatat_oleh IS NOT NULL)
) ENGINE=InnoDB;

-- Pengadaan
CREATE TABLE purchase_order (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_po                VARCHAR(30) NOT NULL,
  distributor_id       INT UNSIGNED NOT NULL,
  dibuat_oleh          INT UNSIGNED NOT NULL COMMENT 'Pemilik',
  tanggal              DATE NOT NULL,
  jadwal_kirim         DATE NULL,
  ekspedisi            VARCHAR(100) NULL COMMENT 'Jasa pengiriman yang dipakai (opsional)',
  status               ENUM('draft','terkirim','dikonfirmasi','dikirim','diterima','tidak_tersedia') NOT NULL DEFAULT 'draft',
  catatan_distributor  TEXT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_po_no (no_po),
  CONSTRAINT fk_po_distributor FOREIGN KEY (distributor_id) REFERENCES distributor(id),
  CONSTRAINT fk_po_user        FOREIGN KEY (dibuat_oleh)    REFERENCES users(id)
) ENGINE=InnoDB;

-- Keuangan
CREATE TABLE pengeluaran (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dicatat_oleh  INT UNSIGNED NOT NULL COMMENT 'Pemilik',
  karyawan_id   INT UNSIGNED NULL COMMENT 'Wajib bila kategori gaji',
  kategori      ENUM('bahan','operasional','perawatan','gaji','sewa') NOT NULL,
  tanggal       DATE NOT NULL,
  nominal       DECIMAL(12,2) NOT NULL,
  keterangan    TEXT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_pengeluaran_pencatat FOREIGN KEY (dicatat_oleh) REFERENCES users(id),
  CONSTRAINT fk_pengeluaran_karyawan FOREIGN KEY (karyawan_id)  REFERENCES users(id),
  CONSTRAINT ck_pengeluaran_nominal CHECK (nominal > 0),
  CONSTRAINT ck_pengeluaran_gaji CHECK (kategori <> 'gaji' OR karyawan_id IS NOT NULL)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. Tabel tingkat ketiga
-- ---------------------------------------------------------------------

CREATE TABLE detail_pesanan (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id         INT UNSIGNED NOT NULL,
  model_id           INT UNSIGNED NOT NULL,
  warna_id           INT UNSIGNED NOT NULL COMMENT 'Harus milik model yang sama (FK gabungan warna_id + model_id)',
  pigura_standar_id  INT UNSIGNED NULL COMMENT 'Kosong bila pesanan custom',
  jenis_bingkai      VARCHAR(100) NULL,
  panjang_cm         DECIMAL(7,2) NULL,
  lebar_cm           DECIMAL(7,2) NULL,
  jumlah             INT NOT NULL DEFAULT 1,
  harga_satuan       DECIMAL(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  CONSTRAINT fk_dp_pesanan  FOREIGN KEY (pesanan_id)        REFERENCES pesanan(id),
  CONSTRAINT fk_dp_model    FOREIGN KEY (model_id)          REFERENCES model_pigura(id),
  CONSTRAINT fk_dp_warna    FOREIGN KEY (warna_id, model_id) REFERENCES warna_pigura(id, model_id),
  CONSTRAINT fk_dp_standar  FOREIGN KEY (pigura_standar_id) REFERENCES pigura_standar(id),
  CONSTRAINT ck_dp_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB;

CREATE TABLE pembayaran (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id    INT UNSIGNED NOT NULL,
  dicatat_oleh  INT UNSIGNED NOT NULL COMMENT 'Karyawan',
  jenis         ENUM('dp','pelunasan') NOT NULL,
  nominal       DECIMAL(12,2) NOT NULL,
  tanggal       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_bayar_pesanan FOREIGN KEY (pesanan_id)   REFERENCES pesanan(id),
  CONSTRAINT fk_bayar_user    FOREIGN KEY (dicatat_oleh) REFERENCES users(id),
  CONSTRAINT ck_bayar_nominal CHECK (nominal > 0)
) ENGINE=InnoDB;

CREATE TABLE detail_po (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  po_id              INT UNSIGNED NOT NULL,
  bahan_baku_id      INT UNSIGNED NOT NULL,
  jumlah             INT NOT NULL,
  harga_kesepakatan  DECIMAL(12,2) NULL COMMENT 'Dasar riwayat harga beli',
  PRIMARY KEY (id),
  CONSTRAINT fk_dpo_po    FOREIGN KEY (po_id)         REFERENCES purchase_order(id),
  CONSTRAINT fk_dpo_bahan FOREIGN KEY (bahan_baku_id) REFERENCES bahan_baku(id),
  CONSTRAINT ck_dpo_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB;

CREATE TABLE penerimaan_barang (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  po_id           INT UNSIGNED NOT NULL,
  diterima_oleh   INT UNSIGNED NOT NULL COMMENT 'Karyawan',
  tanggal_terima  DATE NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_terima_po   FOREIGN KEY (po_id)         REFERENCES purchase_order(id),
  CONSTRAINT fk_terima_user FOREIGN KEY (diterima_oleh) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE riwayat_perawatan (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  jadwal_id             INT UNSIGNED NOT NULL,
  dikonfirmasi_oleh     INT UNSIGNED NOT NULL COMMENT 'Karyawan',
  tanggal_dilaksanakan  DATE NOT NULL,
  catatan               TEXT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_rwt_jadwal FOREIGN KEY (jadwal_id)         REFERENCES jadwal_perawatan(id),
  CONSTRAINT fk_rwt_user   FOREIGN KEY (dikonfirmasi_oleh) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. Tabel tingkat keempat
-- ---------------------------------------------------------------------

CREATE TABLE detail_penerimaan (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  penerimaan_id    INT UNSIGNED NOT NULL,
  detail_po_id     INT UNSIGNED NOT NULL,
  jumlah_diterima  INT NOT NULL COMMENT 'Menambah stok bahan baku (otomatis lewat mutasi_stok)',
  PRIMARY KEY (id),
  CONSTRAINT fk_dtr_terima FOREIGN KEY (penerimaan_id) REFERENCES penerimaan_barang(id),
  CONSTRAINT fk_dtr_dpo    FOREIGN KEY (detail_po_id)  REFERENCES detail_po(id),
  CONSTRAINT ck_dtr_jumlah CHECK (jumlah_diterima > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. mutasi_stok: satu-satunya jalur yang mengubah kolom stok
-- ---------------------------------------------------------------------

CREATE TABLE mutasi_stok (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  bahan_baku_id         INT UNSIGNED NULL COMMENT 'Salah satu dari bahan_baku_id atau pigura_standar_id terisi',
  pigura_standar_id     INT UNSIGNED NULL COMMENT 'Salah satu dari bahan_baku_id atau pigura_standar_id terisi',
  jenis                 ENUM('masuk','keluar') NOT NULL,
  jumlah                INT NOT NULL COMMENT 'Selalu positif; arah ditentukan kolom jenis',
  sumber                ENUM('penerimaan','pesanan','pemakaian','produksi','koreksi') NOT NULL,
  detail_penerimaan_id  INT UNSIGNED NULL COMMENT 'Diisi bila sumber penerimaan',
  detail_pesanan_id     INT UNSIGNED NULL COMMENT 'Diisi bila sumber pesanan; pada sumber pemakaian boleh diisi agar terlacak ke pesanannya',
  dicatat_oleh          INT UNSIGNED NOT NULL COMMENT 'Karyawan atau pemilik',
  tanggal               DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  catatan               TEXT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_mut_bahan    FOREIGN KEY (bahan_baku_id)        REFERENCES bahan_baku(id),
  CONSTRAINT fk_mut_standar  FOREIGN KEY (pigura_standar_id)    REFERENCES pigura_standar(id),
  CONSTRAINT fk_mut_terima   FOREIGN KEY (detail_penerimaan_id) REFERENCES detail_penerimaan(id),
  CONSTRAINT fk_mut_pesanan  FOREIGN KEY (detail_pesanan_id)    REFERENCES detail_pesanan(id),
  CONSTRAINT fk_mut_user     FOREIGN KEY (dicatat_oleh)         REFERENCES users(id),
  CONSTRAINT ck_mut_jumlah CHECK (jumlah > 0),
  CONSTRAINT ck_mut_satu_objek CHECK ((bahan_baku_id IS NULL) <> (pigura_standar_id IS NULL))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. Trigger
-- ---------------------------------------------------------------------
DELIMITER $$

-- 6.1 Stok tidak boleh minus: tolak mutasi keluar yang melebihi stok
CREATE TRIGGER trg_mutasi_stok_bi BEFORE INSERT ON mutasi_stok
FOR EACH ROW
BEGIN
  DECLARE v_stok INT;
  IF NEW.jenis = 'keluar' THEN
    IF NEW.bahan_baku_id IS NOT NULL THEN
      SELECT stok INTO v_stok FROM bahan_baku WHERE id = NEW.bahan_baku_id;
    ELSE
      SELECT stok INTO v_stok FROM pigura_standar WHERE id = NEW.pigura_standar_id;
    END IF;
    IF v_stok IS NULL OR v_stok < NEW.jumlah THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok tidak mencukupi';
    END IF;
  END IF;
END$$

-- 6.2 Kolom stok hanya berubah lewat mutasi_stok
CREATE TRIGGER trg_mutasi_stok_ai AFTER INSERT ON mutasi_stok
FOR EACH ROW
BEGIN
  DECLARE v_delta INT;
  SET v_delta = IF(NEW.jenis = 'masuk', NEW.jumlah, -NEW.jumlah);
  IF NEW.bahan_baku_id IS NOT NULL THEN
    UPDATE bahan_baku SET stok = stok + v_delta WHERE id = NEW.bahan_baku_id;
  ELSE
    UPDATE pigura_standar SET stok = stok + v_delta WHERE id = NEW.pigura_standar_id;
  END IF;
END$$

-- 6.3 Penerimaan barang: catat mutasi masuk bahan baku, lalu perbarui status PO
CREATE TRIGGER trg_detail_penerimaan_ai AFTER INSERT ON detail_penerimaan
FOR EACH ROW
BEGIN
  DECLARE v_bahan INT UNSIGNED;
  DECLARE v_po INT UNSIGNED;
  DECLARE v_user INT UNSIGNED;

  SELECT dpo.bahan_baku_id, dpo.po_id INTO v_bahan, v_po
    FROM detail_po dpo WHERE dpo.id = NEW.detail_po_id;
  SELECT diterima_oleh INTO v_user
    FROM penerimaan_barang WHERE id = NEW.penerimaan_id;

  INSERT INTO mutasi_stok (bahan_baku_id, jenis, jumlah, sumber, detail_penerimaan_id, dicatat_oleh)
  VALUES (v_bahan, 'masuk', NEW.jumlah_diterima, 'penerimaan', NEW.id, v_user);

  -- PO menjadi 'diterima' bila semua item sudah diterima penuh
  IF NOT EXISTS (
    SELECT 1 FROM detail_po d
     WHERE d.po_id = v_po
       AND d.jumlah > COALESCE((SELECT SUM(x.jumlah_diterima) FROM detail_penerimaan x WHERE x.detail_po_id = d.id), 0)
  ) THEN
    UPDATE purchase_order SET status = 'diterima' WHERE id = v_po;
  END IF;
END$$

-- 6.4 Pesanan standar: stok pigura_standar keluar saat pesanan berstatus diterima
-- (a) pesanan daring yang dikonfirmasi: detail sudah ada, status berubah ke diterima
CREATE TRIGGER trg_pesanan_au AFTER UPDATE ON pesanan
FOR EACH ROW
BEGIN
  IF NEW.status = 'diterima' AND OLD.status <> 'diterima' THEN
    INSERT INTO mutasi_stok (pigura_standar_id, jenis, jumlah, sumber, detail_pesanan_id, dicatat_oleh)
    SELECT dp.pigura_standar_id, 'keluar', dp.jumlah, 'pesanan', dp.id, NEW.dicatat_oleh
      FROM detail_pesanan dp
     WHERE dp.pesanan_id = NEW.id AND dp.pigura_standar_id IS NOT NULL;
  END IF;
END$$

-- (b) pesanan toko yang langsung dibuat berstatus diterima: detail masuk setelah pesanan
CREATE TRIGGER trg_detail_pesanan_ai AFTER INSERT ON detail_pesanan
FOR EACH ROW
BEGIN
  DECLARE v_status VARCHAR(30);
  DECLARE v_user INT UNSIGNED;
  IF NEW.pigura_standar_id IS NOT NULL THEN
    SELECT status, dicatat_oleh INTO v_status, v_user FROM pesanan WHERE id = NEW.pesanan_id;
    IF v_status = 'diterima' THEN
      INSERT INTO mutasi_stok (pigura_standar_id, jenis, jumlah, sumber, detail_pesanan_id, dicatat_oleh)
      VALUES (NEW.pigura_standar_id, 'keluar', NEW.jumlah, 'pesanan', NEW.id, v_user);
    END IF;
  END IF;
END$$

-- 6.5 Perawatan: jadwal berikutnya diperbarui otomatis setelah dikonfirmasi
CREATE TRIGGER trg_riwayat_perawatan_ai AFTER INSERT ON riwayat_perawatan
FOR EACH ROW
BEGIN
  UPDATE jadwal_perawatan
     SET tanggal_berikutnya = DATE_ADD(NEW.tanggal_dilaksanakan, INTERVAL interval_hari DAY)
   WHERE id = NEW.jadwal_id;
END$$

DELIMITER ;

-- ---------------------------------------------------------------------
-- 7. View
-- ---------------------------------------------------------------------

CREATE VIEW v_sisa_tagihan AS
SELECT p.id AS pesanan_id, p.no_nota, p.pelanggan_id, p.status, p.total_harga,
       COALESCE(SUM(b.nominal), 0)                  AS total_dibayar,
       p.total_harga - COALESCE(SUM(b.nominal), 0)  AS sisa_tagihan
  FROM pesanan p
  LEFT JOIN pembayaran b ON b.pesanan_id = p.id
 GROUP BY p.id, p.no_nota, p.pelanggan_id, p.status, p.total_harga;

CREATE VIEW v_stok_menipis AS
SELECT 'bahan_baku' AS jenis_stok, id, nama AS nama_item, stok, batas_minimum
  FROM bahan_baku WHERE stok <= batas_minimum
UNION ALL
SELECT 'pigura_standar', id, ukuran, stok, batas_minimum
  FROM pigura_standar WHERE stok <= batas_minimum;

CREATE VIEW v_omzet_harian AS
SELECT DATE(tanggal) AS tanggal, SUM(nominal) AS omzet
  FROM pembayaran
 GROUP BY DATE(tanggal);

CREATE VIEW v_perawatan_jatuh_tempo AS
SELECT id, tugas, interval_hari, tanggal_berikutnya
  FROM jadwal_perawatan
 WHERE aktif = TRUE AND tanggal_berikutnya <= CURDATE();


INSERT INTO sumber_info (nama) VALUES
  ('Mulut ke mulut'), ('Pelanggan lama'), ('Google Maps'), ('Instagram'), ('Lainnya');

INSERT INTO distributor (nama) VALUES ('Sumber Karya Frame'), ('Metro 88');

INSERT INTO bahan_baku (nama, satuan, stok, batas_minimum) VALUES
  ('Fiber Polyframe', 'boks', 0, 3),
  ('Kaca', 'lembar', 0, 0),
  ('Papan belakang', 'lembar', 0, 0);

INSERT INTO pigura_standar (ukuran, harga, stok, batas_minimum) VALUES
  ('4R', 0, 0, 0), ('5R', 0, 0, 0), ('6R', 0, 0, 0), ('8R', 0, 0, 0), ('12R', 0, 0, 0);
