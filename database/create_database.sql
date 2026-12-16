-- Jalankan sekali sebagai administrator database.
-- Akun aplikasi sebaiknya hanya diberi hak pada database ini.
CREATE DATABASE `amr_assessment_lisna`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- Contoh (sesuaikan password secara manual dan jangan simpan rahasia di repo):
-- CREATE USER 'amr_app'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_KUAT';
-- GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
--   ON `amr_assessment_lisna`.* TO 'amr_app'@'localhost';
-- FLUSH PRIVILEGES;
