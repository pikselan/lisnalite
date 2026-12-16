<?php
require_once __DIR__ . '/customers.php';

function customer_import_upload($file, $userId)
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('File CSV tidak berhasil diterima. Periksa batas upload server dan coba lagi.');
    }
    if (!isset($file['size']) || (int) $file['size'] < 1 || (int) $file['size'] > 20 * 1024 * 1024) {
        throw new RuntimeException('Ukuran file harus di bawah 20 MB dan tidak boleh kosong.');
    }
    $originalName = isset($file['name']) ? basename((string) $file['name']) : 'pelanggan.csv';
    if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'csv') {
        throw new RuntimeException('Format yang diterima hanya CSV.');
    }
    $hash = hash_file('sha256', $file['tmp_name']);
    $pdo = db();
    $existing = $pdo->prepare('SELECT id, status FROM import_batches WHERE import_type = :type AND file_sha256 = :hash ORDER BY id DESC LIMIT 1');
    $existing->execute(array(':type' => 'customers', ':hash' => $hash));
    $previous = $existing->fetch();
    if ($previous) {
        return array('batch_id' => (int) $previous['id'], 'existing' => true);
    }

    $handle = fopen($file['tmp_name'], 'rb');
    if (!$handle) {
        throw new RuntimeException('File CSV tidak dapat dibaca.');
    }
    $firstLine = fgets($handle);
    if ($firstLine === false || !preg_match('//u', $firstLine)) {
        fclose($handle);
        throw new RuntimeException('CSV kosong atau bukan teks UTF-8. Simpan kembali sebagai CSV UTF-8.');
    }
    $delimiter = csv_detect_delimiter($firstLine);
    if ($delimiter === null) {
        fclose($handle);
        throw new RuntimeException('Delimiter tidak dikenali. Gunakan CSV dengan pemisah koma atau titik koma dan header yang didukung.');
    }
    rewind($handle);
    $headers = fgetcsv($handle, 0, $delimiter, '"', '\\');
    if (!is_array($headers)) {
        fclose($handle);
        throw new RuntimeException('Header CSV tidak dapat dibaca.');
    }
    try {
        $headerMap = csv_map_headers($headers);
    } catch (Exception $e) {
        fclose($handle);
        throw $e;
    }

    $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $originalName);
    if ($safeName === '' || $safeName === '.' || $safeName === '..') {
        $safeName = 'pelanggan.csv';
    }
    $pdo->beginTransaction();
    try {
        $createBatch = $pdo->prepare("INSERT INTO import_batches (import_type, source_filename, file_sha256, status, created_by) VALUES ('customers', :filename, :hash, 'processing', :user_id)");
        $createBatch->execute(array(':filename' => substr($safeName, 0, 255), ':hash' => $hash, ':user_id' => (int) $userId));
        $batchId = (int) $pdo->lastInsertId();
        $insertRow = $pdo->prepare('INSERT INTO import_batch_rows (import_batch_id, row_number, row_status, id_pelanggan, row_data_json, error_message) VALUES (:batch_id, :row_number, :status, :id_pelanggan, :row_data, :error)');
        $updateRow = $pdo->prepare('UPDATE import_batch_rows SET row_status = :status, error_message = :error WHERE id = :id');
        $seenIds = array();
        $duplicateIds = array();
        $rowsTotal = 0;
        $rowsFailed = 0;
        $lineNumber = 1;
        while (($row = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            $lineNumber++;
            if ($row === array(null)) {
                continue;
            }
            $hasContent = false;
            foreach ($row as $cell) {
                if (trim((string) $cell) !== '') {
                    $hasContent = true;
                    break;
                }
            }
            if (!$hasContent) {
                continue;
            }
            $rowsTotal++;
            if ($rowsTotal > 50000) {
                throw new RuntimeException('CSV melebihi batas 50.000 baris data per batch. Bagi file menjadi beberapa batch.');
            }
            list($values, $error) = csv_customer_from_row($row, $headerMap);
            if (count($row) > count($headers)) {
                $error = 'Jumlah kolom pada baris ini melebihi header; periksa tanda kutip dan delimiter CSV.';
            }
            $idpel = isset($values['id_pelanggan']) ? $values['id_pelanggan'] : null;
            $status = $error === null ? 'valid' : 'error';
            if ($idpel !== null && array_key_exists($idpel, $seenIds)) {
                $status = 'error';
                $error = 'ID Pelanggan muncul lebih dari sekali pada file ini; semua baris dengan ID tersebut dilewati agar tidak menimpa data secara ambigu.';
                if (!isset($duplicateIds[$idpel])) {
                    $previous = $seenIds[$idpel];
                    $updateRow->execute(array(':status' => 'error', ':error' => $error, ':id' => $previous['row_id']));
                    if ($previous['status'] === 'valid') {
                        $rowsFailed++;
                    }
                    $duplicateIds[$idpel] = true;
                }
            } elseif ($idpel !== null) {
                $seenIds[$idpel] = array('row_id' => null, 'status' => $status);
            }
            $json = json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json === false) {
                $status = 'error';
                $error = 'Data baris tidak dapat dikodekan sebagai UTF-8.';
                $json = null;
            }
            $insertRow->execute(array(
                ':batch_id' => $batchId,
                ':row_number' => $lineNumber,
                ':status' => $status,
                ':id_pelanggan' => $idpel,
                ':row_data' => $json,
                ':error' => $error,
            ));
            $insertedRowId = (int) $pdo->lastInsertId();
            if ($idpel !== null && array_key_exists($idpel, $seenIds) && $seenIds[$idpel]['row_id'] === null) {
                $seenIds[$idpel] = array('row_id' => $insertedRowId, 'status' => $status);
            }
            if ($status === 'error') {
                $rowsFailed++;
            }
        }
        fclose($handle);
        $handle = null;
        if ($rowsTotal === 0) {
            throw new RuntimeException('CSV tidak berisi baris data.');
        }
        $finish = $pdo->prepare("UPDATE import_batches SET status = 'preview', rows_total = :total, rows_failed = :failed WHERE id = :id");
        $finish->execute(array(':total' => $rowsTotal, ':failed' => $rowsFailed, ':id' => $batchId));
        $pdo->commit();
        return array('batch_id' => $batchId, 'existing' => false);
    } catch (Exception $e) {
        if (is_resource($handle)) {
            fclose($handle);
        }
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function customer_import_summary($batchId)
{
    $pdo = db();
    $batchQuery = $pdo->prepare('SELECT b.*, u.name AS created_by_name FROM import_batches b LEFT JOIN users u ON u.id = b.created_by WHERE b.id = :id AND b.import_type = :type');
    $batchQuery->execute(array(':id' => (int) $batchId, ':type' => 'customers'));
    $batch = $batchQuery->fetch();
    if (!$batch) {
        return null;
    }
    $countsQuery = $pdo->prepare("SELECT row_status, COUNT(*) AS total FROM import_batch_rows WHERE import_batch_id = :id GROUP BY row_status");
    $countsQuery->execute(array(':id' => (int) $batchId));
    $counts = array('valid' => 0, 'error' => 0);
    foreach ($countsQuery->fetchAll() as $item) {
        $counts[$item['row_status']] = (int) $item['total'];
    }
    if ($batch['status'] === 'completed') {
        $counts['matched'] = (int) $batch['rows_updated'];
        $counts['new'] = (int) $batch['rows_inserted'];
    } else {
        $existingQuery = $pdo->prepare("SELECT COUNT(DISTINCT r.id_pelanggan) FROM import_batch_rows r INNER JOIN customers c ON c.id_pelanggan = r.id_pelanggan AND c.deleted_at IS NULL WHERE r.import_batch_id = :id AND r.row_status = 'valid'");
        $existingQuery->execute(array(':id' => (int) $batchId));
        $counts['matched'] = (int) $existingQuery->fetchColumn();
        $counts['new'] = max(0, $counts['valid'] - $counts['matched']);
    }
    $sampleQuery = $pdo->prepare("SELECT row_number, row_status, id_pelanggan, row_data_json, error_message FROM import_batch_rows WHERE import_batch_id = :id ORDER BY (row_status = 'error') DESC, id LIMIT 25");
    $sampleQuery->execute(array(':id' => (int) $batchId));
    $batch['sample_rows'] = $sampleQuery->fetchAll();
    $batch['counts'] = $counts;
    return $batch;
}

function customer_import_apply($batchId, $user)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $batchQuery = $pdo->prepare("SELECT * FROM import_batches WHERE id = :id AND import_type = 'customers' FOR UPDATE");
        $batchQuery->execute(array(':id' => (int) $batchId));
        $batch = $batchQuery->fetch();
        if (!$batch) {
            throw new RuntimeException('Batch import tidak ditemukan.');
        }
        if ($batch['status'] !== 'preview') {
            throw new RuntimeException('Batch ini sudah diproses atau tidak berada dalam status preview. Import yang sudah selesai tidak dapat dijalankan ulang.');
        }

        // Load one current row per ID Pel; duplicate customer history remains intact.
        $latestRows = $pdo->query('SELECT id, id_pelanggan, nama, alamat, tarif_daya, nomor_meter, merk_meter, type_meter, nomor_modem, merk_modem, type_modem, provider, gsm, berkas, nomor_box, nomor_urut, kode_box, nomor_map FROM customers WHERE deleted_at IS NULL ORDER BY id_pelanggan, updated_at DESC, created_at DESC, id DESC')->fetchAll();
        $latestById = array();
        foreach ($latestRows as $customer) {
            if (!isset($latestById[$customer['id_pelanggan']])) {
                $latestById[$customer['id_pelanggan']] = $customer;
            }
        }

        $fields = array_keys(customer_fields());
        $assignments = array();
        $columns = array();
        $placeholders = array();
        foreach ($fields as $field) {
            $assignments[] = $field . ' = :' . $field;
            $columns[] = $field;
            $placeholders[] = ':' . $field;
        }
        $update = $pdo->prepare('UPDATE customers SET ' . implode(', ', $assignments) . ', updated_at = NOW() WHERE id = :id');
        $insert = $pdo->prepare('INSERT INTO customers (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')');
        $readRows = $pdo->prepare("SELECT id, id_pelanggan, row_data_json FROM import_batch_rows WHERE import_batch_id = :id AND row_status = 'valid' ORDER BY id");
        $readRows->execute(array(':id' => (int) $batchId));
        $updateRow = $pdo->prepare('UPDATE import_batch_rows SET matched_customer_id = :customer_id WHERE id = :id');
        $inserted = 0;
        $updated = 0;
        $unchanged = 0;
        while ($stage = $readRows->fetch()) {
            $values = json_decode($stage['row_data_json'], true);
            if (!is_array($values) || empty($values['id_pelanggan'])) {
                throw new RuntimeException('Data staging baris ' . $stage['id'] . ' rusak; transaksi dibatalkan.');
            }
            $values = customer_input_values($values);
            $idpel = $values['id_pelanggan'];
            if (isset($latestById[$idpel])) {
                $current = $latestById[$idpel];
                $changed = false;
                foreach ($fields as $field) {
                    $currentValue = isset($current[$field]) ? $current[$field] : null;
                    if ((string) ($currentValue === null ? '' : $currentValue) !== (string) ($values[$field] === null ? '' : $values[$field])) {
                        $changed = true;
                        break;
                    }
                }
                if ($changed) {
                    $params = array();
                    foreach ($fields as $field) {
                        $params[':' . $field] = $values[$field];
                    }
                    $params[':id'] = (int) $current['id'];
                    $update->execute($params);
                    $current = array_merge($current, $values);
                    $current['updated_at'] = date('Y-m-d H:i:s');
                    $latestById[$idpel] = $current;
                    $updated++;
                } else {
                    $unchanged++;
                }
                $updateRow->execute(array(':customer_id' => (int) $current['id'], ':id' => (int) $stage['id']));
            } else {
                $params = array();
                foreach ($fields as $field) {
                    $params[':' . $field] = $values[$field];
                }
                $insert->execute($params);
                $newId = (int) $pdo->lastInsertId();
                $values['id'] = $newId;
                $latestById[$idpel] = $values;
                $updateRow->execute(array(':customer_id' => $newId, ':id' => (int) $stage['id']));
                $inserted++;
            }
        }

        $failed = (int) $batch['rows_failed'];
        $finish = $pdo->prepare("UPDATE import_batches SET status = 'completed', rows_inserted = :inserted, rows_updated = :updated, rows_skipped = :skipped, completed_at = NOW() WHERE id = :id");
        $finish->execute(array(':inserted' => $inserted, ':updated' => $updated, ':skipped' => $unchanged + $failed, ':id' => (int) $batchId));
        $details = json_encode(array('batch_id' => (int) $batchId, 'inserted' => $inserted, 'updated' => $updated, 'unchanged' => $unchanged, 'failed' => $failed), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $audit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details_json, ip_address) VALUES (:user_id, 'customers.import', 'import_batch', :entity_id, :details, :ip)");
        $audit->execute(array(
            ':user_id' => (int) $user['id'],
            ':entity_id' => (string) $batchId,
            ':details' => $details,
            ':ip' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null,
        ));
        $pdo->commit();
        return array('inserted' => $inserted, 'updated' => $updated, 'unchanged' => $unchanged, 'failed' => $failed);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
