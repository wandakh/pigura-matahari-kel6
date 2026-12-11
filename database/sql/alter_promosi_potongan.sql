-- Skrip migrasi tambahan untuk tim yang sudah mengimpor pigura_matahari_schema.sql versi sebelumnya.
-- Menambahkan dukungan potongan harga otomatis pada tabel promosi dan relasi promosi_id pada tabel pesanan.

ALTER TABLE promosi
  ADD COLUMN jenis_potongan ENUM('persen','nominal') NOT NULL DEFAULT 'persen' AFTER isi,
  ADD COLUMN nilai_potongan DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER jenis_potongan,
  ADD COLUMN berlaku_untuk  ENUM('semua','standar','custom') NOT NULL DEFAULT 'semua' AFTER nilai_potongan,
  ADD COLUMN model_id       INT UNSIGNED NULL AFTER berlaku_untuk,
  ADD CONSTRAINT fk_promosi_model FOREIGN KEY (model_id) REFERENCES model_pigura (id) ON DELETE SET NULL,
  ADD CONSTRAINT ck_promosi_nilai CHECK (nilai_potongan >= 0 AND (jenis_potongan <> 'persen' OR nilai_potongan <= 100));

ALTER TABLE pesanan
  ADD COLUMN promosi_id INT UNSIGNED NULL AFTER pelanggan_id,
  ADD CONSTRAINT fk_pesanan_promosi FOREIGN KEY (promosi_id) REFERENCES promosi (id) ON DELETE SET NULL;
