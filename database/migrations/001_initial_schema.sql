CREATE TABLE IF NOT EXISTS roles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(32) NOT NULL,
  display_name VARCHAR(80) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_active_created (is_active, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_roles (
  user_id BIGINT UNSIGNED NOT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, role_id),
  CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pelanggan VARCHAR(64) NOT NULL,
  nama VARCHAR(255) DEFAULT NULL,
  alamat TEXT DEFAULT NULL,
  tarif_daya VARCHAR(100) DEFAULT NULL,
  nomor_meter VARCHAR(100) DEFAULT NULL,
  merk_meter VARCHAR(100) DEFAULT NULL,
  type_meter VARCHAR(100) DEFAULT NULL,
  nomor_modem VARCHAR(100) DEFAULT NULL,
  merk_modem VARCHAR(100) DEFAULT NULL,
  type_modem VARCHAR(100) DEFAULT NULL,
  provider VARCHAR(100) DEFAULT NULL,
  gsm VARCHAR(100) DEFAULT NULL,
  berkas VARCHAR(100) DEFAULT NULL,
  nomor_box VARCHAR(100) DEFAULT NULL,
  nomor_urut VARCHAR(100) DEFAULT NULL,
  kode_box VARCHAR(100) DEFAULT NULL,
  nomor_map VARCHAR(100) DEFAULT NULL,
  source_updated_at DATETIME DEFAULT NULL,
  source_system VARCHAR(80) DEFAULT NULL,
  source_record_id VARCHAR(100) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_customers_idpel_latest (id_pelanggan, updated_at, id),
  KEY idx_customers_created (created_at, id),
  UNIQUE KEY uq_customers_source_record (source_system, source_record_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_types (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  category VARCHAR(40) NOT NULL,
  name VARCHAR(150) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_activity_types_category_name (category, name),
  KEY idx_activity_types_active_order (is_active, category, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activities (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED DEFAULT NULL,
  activity_type_id BIGINT UNSIGNED DEFAULT NULL,
  category VARCHAR(40) NOT NULL DEFAULT 'AMR',
  no_ba VARCHAR(100) DEFAULT NULL,
  activity_date DATETIME DEFAULT NULL,
  coordinates VARCHAR(100) DEFAULT NULL,
  data_sesudah VARCHAR(255) DEFAULT NULL,
  kondisi_box VARCHAR(100) DEFAULT NULL,
  kondisi_meter VARCHAR(100) DEFAULT NULL,
  kondisi_sr VARCHAR(100) DEFAULT NULL,
  shuntrip VARCHAR(100) DEFAULT NULL,
  pembatas VARCHAR(100) DEFAULT NULL,
  merek_pembatas VARCHAR(100) DEFAULT NULL,
  arus_pembatas DECIMAL(12,3) DEFAULT NULL,
  ratio_ct VARCHAR(100) DEFAULT NULL,
  cosphi VARCHAR(100) DEFAULT NULL,
  arus_r DECIMAL(12,3) DEFAULT NULL,
  arus_s DECIMAL(12,3) DEFAULT NULL,
  arus_t DECIMAL(12,3) DEFAULT NULL,
  tegangan_r DECIMAL(12,3) DEFAULT NULL,
  tegangan_s DECIMAL(12,3) DEFAULT NULL,
  tegangan_t DECIMAL(12,3) DEFAULT NULL,
  wbp DECIMAL(14,3) DEFAULT NULL,
  lwbp1 DECIMAL(14,3) DEFAULT NULL,
  lwbp2 DECIMAL(14,3) DEFAULT NULL,
  total DECIMAL(14,3) DEFAULT NULL,
  kvarh DECIMAL(14,3) DEFAULT NULL,
  input_tegangan VARCHAR(100) DEFAULT NULL,
  error_kwh VARCHAR(100) DEFAULT NULL,
  error_ct_r VARCHAR(100) DEFAULT NULL,
  error_ct_s VARCHAR(100) DEFAULT NULL,
  error_ct_t VARCHAR(100) DEFAULT NULL,
  nomor_modem_baru VARCHAR(100) DEFAULT NULL,
  merk_modem_baru VARCHAR(100) DEFAULT NULL,
  type_modem_baru VARCHAR(100) DEFAULT NULL,
  gsm_baru VARCHAR(100) DEFAULT NULL,
  provider_baru VARCHAR(100) DEFAULT NULL,
  segel_lama VARCHAR(255) DEFAULT NULL,
  segel_baru VARCHAR(255) DEFAULT NULL,
  pintu_luar_atas VARCHAR(255) DEFAULT NULL,
  pintu_luar_bawah VARCHAR(255) DEFAULT NULL,
  terminal_kwh VARCHAR(255) DEFAULT NULL,
  modem VARCHAR(255) DEFAULT NULL,
  pemakaian VARCHAR(255) DEFAULT NULL,
  peruntukan TEXT DEFAULT NULL,
  telepon_pelanggan VARCHAR(50) DEFAULT NULL,
  kesimpulan TEXT DEFAULT NULL,
  customer_id_snapshot VARCHAR(64) DEFAULT NULL,
  nama_snapshot VARCHAR(255) DEFAULT NULL,
  alamat_snapshot TEXT DEFAULT NULL,
  tarif_daya_snapshot VARCHAR(100) DEFAULT NULL,
  nomor_meter_snapshot VARCHAR(100) DEFAULT NULL,
  petugas_snapshot VARCHAR(150) DEFAULT NULL,
  created_by BIGINT UNSIGNED DEFAULT NULL,
  source_system VARCHAR(80) DEFAULT NULL,
  source_record_id VARCHAR(100) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_activities_created (created_at, id),
  KEY idx_activities_date (activity_date, id),
  KEY idx_activities_customer (customer_id, created_at),
  KEY idx_activities_category_type (category, activity_type_id),
  UNIQUE KEY uq_activities_source_record (source_system, source_record_id),
  CONSTRAINT fk_activities_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  CONSTRAINT fk_activities_type FOREIGN KEY (activity_type_id) REFERENCES activity_types(id) ON DELETE SET NULL,
  CONSTRAINT fk_activities_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_photos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  activity_id BIGINT UNSIGNED NOT NULL,
  slot VARCHAR(40) NOT NULL,
  file_path VARCHAR(500) NOT NULL,
  mime_type VARCHAR(80) NOT NULL DEFAULT 'image/jpeg',
  file_size INT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_activity_photos_slot (activity_id, slot),
  CONSTRAINT fk_activity_photos_activity FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS import_batches (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  import_type VARCHAR(40) NOT NULL,
  source_filename VARCHAR(255) NOT NULL,
  file_sha256 CHAR(64) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'preview',
  rows_total INT UNSIGNED NOT NULL DEFAULT 0,
  rows_inserted INT UNSIGNED NOT NULL DEFAULT 0,
  rows_updated INT UNSIGNED NOT NULL DEFAULT 0,
  rows_skipped INT UNSIGNED NOT NULL DEFAULT 0,
  rows_failed INT UNSIGNED NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_import_batches_hash (file_sha256, import_type),
  KEY idx_import_batches_created (created_at),
  CONSTRAINT fk_import_batches_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME DEFAULT NULL,
  last_used_at DATETIME DEFAULT NULL,
  revoked_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_api_tokens_hash (token_hash),
  KEY idx_api_tokens_user (user_id, revoked_at),
  CONSTRAINT fk_api_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED DEFAULT NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(80) DEFAULT NULL,
  entity_id VARCHAR(100) DEFAULT NULL,
  details_json TEXT DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_logs_created (created_at),
  KEY idx_audit_logs_entity (entity_type, entity_id),
  CONSTRAINT fk_audit_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email_hash CHAR(64) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_login_attempts_keys_time (email_hash, ip_hash, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO roles (name, display_name) VALUES
  ('superadmin', 'Superadmin'),
  ('admin', 'Admin'),
  ('staff', 'Staff'),
  ('petugas', 'Petugas')
ON DUPLICATE KEY UPDATE display_name = VALUES(display_name);

INSERT INTO activity_types (category, name, sort_order) VALUES
  ('AMR', 'Pemeriksaan', 10),
  ('AMR', 'Perbaikan / Pemeliharaan Komunikasi AMR', 20),
  ('ASSESSMENT', 'Assessment', 30)
ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
