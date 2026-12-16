<?php
function customer_fields()
{
    return array(
        'id_pelanggan' => 'ID Pelanggan',
        'nama' => 'Nama pelanggan',
        'alamat' => 'Alamat',
        'tarif_daya' => 'Tarif / daya',
        'nomor_meter' => 'Nomor meter',
        'merk_meter' => 'Merek meter',
        'type_meter' => 'Tipe meter',
        'nomor_modem' => 'Nomor modem',
        'merk_modem' => 'Merek modem',
        'type_modem' => 'Tipe modem',
        'provider' => 'Provider GSM',
        'gsm' => 'Nomor GSM / SIM',
        'berkas' => 'Berkas',
        'nomor_box' => 'Nomor box',
        'nomor_urut' => 'Nomor urut',
        'kode_box' => 'Kode box',
        'nomor_map' => 'Nomor map',
    );
}

function customer_input_values($source)
{
    $values = array();
    foreach (customer_fields() as $field => $label) {
        $raw = isset($source[$field]) && !is_array($source[$field]) ? $source[$field] : '';
        $value = trim((string) $raw);
        $values[$field] = $value === '' ? null : $value;
    }
    return $values;
}

function validate_customer($values)
{
    $errors = array();
    if (empty($values['id_pelanggan'])) {
        $errors['id_pelanggan'] = 'ID pelanggan wajib diisi.';
    } elseif (strlen($values['id_pelanggan']) > 64) {
        $errors['id_pelanggan'] = 'ID pelanggan maksimal 64 karakter.';
    } else {
        $normalized = normalize_customer_id($values['id_pelanggan']);
        if ($normalized === null) {
            $errors['id_pelanggan'] = 'Masukkan ID pelanggan sebagai angka lengkap. Notasi ilmiah yang kehilangan presisi ditolak agar tidak mengubah ID.';
        } else {
            $values['id_pelanggan'] = $normalized;
        }
    }
    if (empty($values['nama'])) {
        $errors['nama'] = 'Nama pelanggan wajib diisi.';
    }
    $limits = array(
        'nama' => 255, 'tarif_daya' => 100, 'nomor_meter' => 100,
        'merk_meter' => 100, 'type_meter' => 100, 'nomor_modem' => 100,
        'merk_modem' => 100, 'type_modem' => 100, 'provider' => 100,
        'gsm' => 100, 'berkas' => 100, 'nomor_box' => 100,
        'nomor_urut' => 100, 'kode_box' => 100, 'nomor_map' => 100,
    );
    foreach ($limits as $field => $limit) {
        if (isset($values[$field]) && $values[$field] !== null && strlen($values[$field]) > $limit) {
            $errors[$field] = customer_fields()[$field] . ' terlalu panjang (maksimal ' . $limit . ' karakter).';
        }
    }
    return array($values, $errors);
}

/** Normalize Excel's scientific notation without passing identifiers through float. */
function normalize_customer_id($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }
    $value = preg_replace('/^\xEF\xBB\xBF/', '', $value);
    if (preg_match('/^\d+\.0+$/', $value)) {
        $value = substr($value, 0, strpos($value, '.'));
    }
    if (preg_match('/^\d+$/', $value)) {
        return $value;
    }
    if (!preg_match('/^\+?(\d+)(?:\.(\d*))?[eE]([+-]?\d+)$/', $value, $match)) {
        return null;
    }
    $whole = $match[1];
    $fraction = isset($match[2]) ? $match[2] : '';
    $significantDigits = ltrim($whole . $fraction, '0');
    if (strlen($significantDigits) < 12) {
        return null;
    }
    $exponent = (int) $match[3];
    if ($exponent > 32 || $exponent < -32) {
        return null;
    }
    $digits = $whole . $fraction;
    $point = strlen($whole) + $exponent;
    if ($point < 1) {
        return null;
    }
    if ($point < strlen($digits)) {
        if (trim(substr($digits, $point), '0') !== '') {
            return null;
        }
        $digits = substr($digits, 0, $point);
    } elseif ($point > strlen($digits)) {
        $digits .= str_repeat('0', $point - strlen($digits));
    }
    $digits = ltrim($digits, '0');
    return $digits === '' ? '0' : $digits;
}

function customer_find($id)
{
    $stmt = db()->prepare('SELECT * FROM customers WHERE id = :id AND deleted_at IS NULL LIMIT 1');
    $stmt->execute(array(':id' => (int) $id));
    return $stmt->fetch();
}

function customer_latest_by_idpel($idpel)
{
    $stmt = db()->prepare('SELECT * FROM customers WHERE id_pelanggan = :id_pelanggan AND deleted_at IS NULL ORDER BY updated_at DESC, created_at DESC, id DESC LIMIT 1');
    $stmt->execute(array(':id_pelanggan' => (string) $idpel));
    return $stmt->fetch();
}

function set_flash($key, $message)
{
    $_SESSION['_flash'][$key] = $message;
}

function take_flash($key)
{
    if (!isset($_SESSION['_flash'][$key])) {
        return null;
    }
    $value = $_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);
    return $value;
}

function csv_header_aliases()
{
    return array(
        'id_pelanggan' => array('ID PELANGGAN', 'ID PEL', 'IDPEL', 'ID PELANGGAN PLN', 'IDPEL PELANGGAN'),
        'nama' => array('NAME', 'NAMA', 'NAMA PELANGGAN'),
        'alamat' => array('ADDRESS', 'ALAMAT'),
        'tarif' => array('TARIF'),
        'daya' => array('DAYA'),
        'tarif_daya' => array('TARIF DAYA', 'TARIF/DAYA', 'TARIF DAN DAYA'),
        'nomor_meter' => array('NO METER', 'NOMOR METER', 'NOMOR KWH', 'NO KWH'),
        'merk_meter' => array('MERK METER', 'MEREK METER'),
        'type_meter' => array('TYPE METER', 'TIPE METER'),
        'nomor_modem' => array('NO COMM DEVICE', 'NOMOR MODEM', 'NO MODEM', 'NO COMM'),
        'merk_modem' => array('MERK COMM DEVICE', 'MERK MODEM', 'MEREK MODEM'),
        'type_modem' => array('TYPE COMM DEVICE', 'TYPE MODEM', 'TIPE MODEM'),
        'gsm' => array('NO SIM', 'NOMOR GSM', 'NO GSM', 'GSM'),
        'provider' => array('PROVIDER', 'PROVIDER GSM'),
        'berkas' => array('BERKAS'),
        'nomor_box' => array('NOMOR BOX', 'NO BOX'),
        'nomor_urut' => array('NOMOR URUT', 'NO URUT'),
        'kode_box' => array('KODE BOX'),
        'nomor_map' => array('NOMOR MAP', 'NO MAP'),
    );
}

function csv_normalize_header($value)
{
    $value = preg_replace('/^\xEF\xBB\xBF/', '', (string) $value);
    $value = strtoupper(trim($value));
    $value = preg_replace('/\s+/', ' ', $value);
    return $value;
}

function csv_detect_delimiter($firstLine)
{
    $candidates = array(';', ',');
    $aliases = csv_header_aliases();
    $bestDelimiter = ';';
    $bestScore = -1;
    foreach ($candidates as $delimiter) {
        $headers = str_getcsv($firstLine, $delimiter, '"', '\\');
        $normalized = array_map('csv_normalize_header', $headers);
        $score = 0;
        foreach ($aliases as $choices) {
            foreach ($choices as $choice) {
                if (in_array($choice, $normalized, true)) {
                    $score++;
                    break;
                }
            }
        }
        if ($score > $bestScore) {
            $bestScore = $score;
            $bestDelimiter = $delimiter;
        }
    }
    return $bestScore >= 2 ? $bestDelimiter : null;
}

function csv_map_headers($headers)
{
    $normalized = array();
    foreach ($headers as $index => $header) {
        $normalized[csv_normalize_header($header)] = $index;
    }
    $map = array();
    foreach (csv_header_aliases() as $field => $aliases) {
        foreach ($aliases as $alias) {
            if (array_key_exists($alias, $normalized)) {
                $map[$field] = $normalized[$alias];
                break;
            }
        }
    }
    if (!isset($map['id_pelanggan']) || !isset($map['nama'])) {
        throw new RuntimeException('Header wajib tidak ditemukan. Pastikan tersedia kolom ID Pelanggan/ID Pel dan Nama/Name.');
    }
    return $map;
}

function csv_cell($row, $map, $key)
{
    if (!isset($map[$key]) || !array_key_exists($map[$key], $row)) {
        return null;
    }
    $value = trim((string) $row[$map[$key]]);
    if ($value === '') {
        return null;
    }
    return $value;
}

function csv_customer_from_row($row, $map)
{
    $idpel = csv_cell($row, $map, 'id_pelanggan');
    $normalizedId = normalize_customer_id($idpel);
    $tarifDaya = csv_cell($row, $map, 'tarif_daya');
    if ($tarifDaya === null) {
        $tarif = csv_cell($row, $map, 'tarif');
        $daya = csv_cell($row, $map, 'daya');
        $tarifDaya = $tarif === null ? $daya : ($daya === null ? $tarif : $tarif . '/' . $daya);
    }
    $values = array(
        'id_pelanggan' => $normalizedId,
        'nama' => csv_cell($row, $map, 'nama'),
        'alamat' => csv_cell($row, $map, 'alamat'),
        'tarif_daya' => $tarifDaya,
        'nomor_meter' => csv_cell($row, $map, 'nomor_meter'),
        'merk_meter' => csv_cell($row, $map, 'merk_meter'),
        'type_meter' => csv_cell($row, $map, 'type_meter'),
        'nomor_modem' => csv_cell($row, $map, 'nomor_modem'),
        'merk_modem' => csv_cell($row, $map, 'merk_modem'),
        'type_modem' => csv_cell($row, $map, 'type_modem'),
        'provider' => csv_cell($row, $map, 'provider'),
        'gsm' => csv_cell($row, $map, 'gsm'),
        'berkas' => csv_cell($row, $map, 'berkas'),
        'nomor_box' => csv_cell($row, $map, 'nomor_box'),
        'nomor_urut' => csv_cell($row, $map, 'nomor_urut'),
        'kode_box' => csv_cell($row, $map, 'kode_box'),
        'nomor_map' => csv_cell($row, $map, 'nomor_map'),
    );
    if ($values['id_pelanggan'] === null) {
        return array($values, 'ID Pelanggan kosong atau formatnya tidak valid.');
    }
    if ($values['nama'] === null) {
        return array($values, 'Nama pelanggan kosong.');
    }
    list($values, $errors) = validate_customer($values);
    if (!empty($errors)) {
        return array($values, reset($errors));
    }
    return array($values, null);
}
