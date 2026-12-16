ALTER TABLE import_batches
  ADD UNIQUE KEY uq_import_batches_type_hash (import_type, file_sha256);

CREATE TABLE IF NOT EXISTS import_batch_rows (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  import_batch_id BIGINT UNSIGNED NOT NULL,
  row_number INT UNSIGNED NOT NULL,
  row_status VARCHAR(24) NOT NULL DEFAULT 'valid',
  id_pelanggan VARCHAR(64) DEFAULT NULL,
  row_data_json LONGTEXT DEFAULT NULL,
  error_message VARCHAR(500) DEFAULT NULL,
  matched_customer_id BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_import_batch_row (import_batch_id, row_number),
  KEY idx_import_batch_rows_status (import_batch_id, row_status, id),
  KEY idx_import_batch_rows_idpel (import_batch_id, id_pelanggan),
  CONSTRAINT fk_import_batch_rows_batch FOREIGN KEY (import_batch_id) REFERENCES import_batches(id) ON DELETE CASCADE,
  CONSTRAINT fk_import_batch_rows_customer FOREIGN KEY (matched_customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
