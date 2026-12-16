<?php
require_once dirname(__DIR__) . '/app/customers.php';

function check_equal($expected, $actual, $label)
{
    if ($expected !== $actual) {
        fwrite(STDERR, 'FAIL: ' . $label . ' expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n");
        exit(1);
    }
    echo 'PASS: ' . $label . "\n";
}

check_equal('546401377028', normalize_customer_id('546401377028'), 'ID Pel numeric kept as text');
check_equal('566401234567', normalize_customer_id('5.66401234567E+11'), 'scientific notation with full precision expands exactly');
check_equal(null, normalize_customer_id('5.664E+11'), 'lossy scientific notation rejected');
check_equal('001234567890', normalize_customer_id('001234567890'), 'leading zeros preserved');
check_equal(';', csv_detect_delimiter("ID PELANGGAN;NAME;ADDRESS\n"), 'semicolon header detection');
check_equal(',', csv_detect_delimiter('"ID Pel",Nama Pelanggan,Alamat' . "\n"), 'comma header detection');

$header = array('BERKAS', 'NOMOR BOX', 'NOMOR URUT', 'ID PELANGGAN', 'NAME', 'ADDRESS', 'TARIF', 'DAYA', 'NO METER');
$map = csv_map_headers($header);
$row = array('', '', '', '546401377028', 'AJAN B OTANG', 'KP KAWARON ILIR', 'B2', '16500', '24331744805');
list($customer, $error) = csv_customer_from_row($row, $map);
check_equal(null, $error, 'valid import row accepted');
check_equal('546401377028', $customer['id_pelanggan'], 'customer header mapping for ID Pelanggan');
check_equal('B2/16500', $customer['tarif_daya'], 'tariff and daya combined');

$legacyHeader = array('ID Pel', 'Nama Pelanggan', 'Alamat', 'Tarif', 'Daya', 'Nomor Meter');
$legacyMap = csv_map_headers($legacyHeader);
check_equal(0, $legacyMap['id_pelanggan'], 'legacy export ID Pel alias mapped');

echo "Semua pengujian murni pelanggan selesai.\n";
