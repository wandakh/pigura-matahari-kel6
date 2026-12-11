-- Skrip migrasi tambahan untuk tim yang sudah mengimpor pigura_matahari_schema.sql versi sebelumnya.
-- Menambahkan kolom email unik pada tabel users untuk pendaftaran dan login pelanggan.

ALTER TABLE users
  ADD COLUMN email VARCHAR(150) NULL COMMENT 'wajib diisi saat pendaftaran pelanggan daring; dipakai untuk login alternatif' AFTER username,
  ADD UNIQUE KEY uq_users_email (email);
