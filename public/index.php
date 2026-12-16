<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/customer_actions.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';

if ($path === '/logout' && $method === 'POST') {
    verify_csrf();
    auth_logout();
    redirect_to('/login');
}

if ($path === '/login' && $method === 'POST') {
    verify_csrf();
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
    if (auth_login($email, $password)) {
        redirect_to('/');
    }
    $_SESSION['login_error'] = 'Email atau password tidak valid, atau sementara dibatasi. Periksa kembali dan coba lagi.';
    redirect_to('/login');
}

if ($path === '/login') {
    if (current_user()) {
        redirect_to('/');
    }
    $error = isset($_SESSION['login_error']) ? $_SESSION['login_error'] : '';
    unset($_SESSION['login_error']);
    require dirname(__DIR__) . '/includes/login.php';
    exit;
}

if (strpos($path, '/customers') === 0) {
    require_login();

    if ($path === '/customers' && $method === 'GET') {
        require_capability('customers.view');
        $user = current_user();
        $search = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
        $page = isset($_GET['page']) ? max(1, min(100000, (int) $_GET['page'])) : 1;
        $listing = customer_table_rows($search, $page, 25);
        $user = current_user();
        require dirname(__DIR__) . '/includes/customers-index.php';
        exit;
    }

    if ($path === '/customers/create' && $method === 'GET') {
        require_capability('customers.create');
        $user = current_user();
        $customer = null;
        $values = array_fill_keys(array_keys(customer_fields()), '');
        $formErrors = array();
        $formError = '';
        $formMode = 'create';
        $formAction = '/customers';
        require dirname(__DIR__) . '/includes/customer-form.php';
        exit;
    }

    if ($path === '/customers' && $method === 'POST') {
        require_capability('customers.create');
        verify_csrf();
        list($values, $formErrors) = validate_customer(customer_input_values($_POST));
        if (!empty($formErrors)) {
            http_response_code(422);
            $user = current_user();
            $customer = null;
            $formError = 'Periksa kembali kolom yang ditandai.';
            $formMode = 'create';
            $formAction = '/customers';
            require dirname(__DIR__) . '/includes/customer-form.php';
            exit;
        }
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $customerId = customer_save($values);
            customer_audit(current_user()['id'], 'customers.create', $customerId, array('fields' => array_keys($values)));
            $pdo->commit();
            set_flash('success', 'Data pelanggan berhasil ditambahkan.');
            redirect_to('/customers/' . $customerId);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            error_log('Customer create failed: ' . $e->getMessage());
            http_response_code(500);
            $user = current_user();
            $customer = null;
            $formError = 'Data belum tersimpan. Periksa koneksi database lalu coba lagi.';
            $formMode = 'create';
            $formAction = '/customers';
            $formErrors = array();
            require dirname(__DIR__) . '/includes/customer-form.php';
            exit;
        }
    }

    if ($path === '/customers/import' && $method === 'GET') {
        require_capability('customers.import');
        $user = current_user();
        $historyQuery = db()->query("SELECT id, source_filename, file_sha256, status, rows_total, rows_inserted, rows_updated, rows_skipped, rows_failed, created_at FROM import_batches WHERE import_type = 'customers' ORDER BY created_at DESC, id DESC LIMIT 12");
        $history = $historyQuery->fetchAll();
        require dirname(__DIR__) . '/includes/customer-import.php';
        exit;
    }

    if ($path === '/customers/import' && $method === 'POST') {
        require_capability('customers.import');
        verify_csrf();
        if (function_exists('set_time_limit')) { @set_time_limit(120); }
        try {
            $result = customer_import_upload(isset($_FILES['customer_csv']) ? $_FILES['customer_csv'] : array(), current_user()['id']);
            if ($result['existing']) {
                set_flash('success', 'File dengan checksum yang sama sudah pernah masuk sebagai batch #' . $result['batch_id'] . '; file tidak diproses ulang.');
            } else {
                set_flash('success', 'CSV berhasil divalidasi. Tinjau ringkasan sebelum menerapkan perubahan.');
            }
            redirect_to('/customers/import/' . (int) $result['batch_id']);
        } catch (Exception $e) {
            if (get_class($e) === 'RuntimeException') {
                set_flash('error', $e->getMessage());
            } else {
                error_log('Customer import upload failed: ' . $e->getMessage());
                set_flash('error', 'File gagal diproses. Periksa file dan koneksi database, lalu coba kembali.');
            }
            redirect_to('/customers/import');
        }
    }

    if (preg_match('#^/customers/import/(\\d+)$#', $path, $matches) && $method === 'GET') {
        require_capability('customers.import');
        $batch = customer_import_summary((int) $matches[1]);
        if (!$batch) { http_response_code(404); require dirname(__DIR__) . '/includes/not-found.php'; exit; }
        $user = current_user();
        require dirname(__DIR__) . '/includes/customer-import-preview.php';
        exit;
    }

    if (preg_match('#^/customers/import/(\\d+)/apply$#', $path, $matches) && $method === 'POST') {
        require_capability('customers.import');
        verify_csrf();
        if (function_exists('set_time_limit')) { @set_time_limit(300); }
        try {
            $result = customer_import_apply((int) $matches[1], current_user());
            set_flash('success', 'Import selesai: ' . $result['inserted'] . ' data baru, ' . $result['updated'] . ' diperbarui, ' . $result['unchanged'] . ' tidak berubah, ' . $result['failed'] . ' bermasalah.');
        } catch (Exception $e) {
            if (get_class($e) === 'RuntimeException') {
                set_flash('error', $e->getMessage());
            } else {
                error_log('Customer import apply failed: ' . $e->getMessage());
                set_flash('error', 'Import gagal dan perubahan database dibatalkan. Periksa log server sebelum mencoba kembali.');
            }
        }
        redirect_to('/customers/import/' . (int) $matches[1]);
    }

    if (preg_match('#^/customers/(\\d+)/edit$#', $path, $matches) && $method === 'GET') {
        require_capability('customers.edit');
        $customer = customer_find((int) $matches[1]);
        if (!$customer) { http_response_code(404); require dirname(__DIR__) . '/includes/not-found.php'; exit; }
        $user = current_user();
        $values = $customer;
        $formErrors = array();
        $formError = '';
        $formMode = 'edit';
        $formAction = '/customers/' . (int) $customer['id'] . '/update';
        require dirname(__DIR__) . '/includes/customer-form.php';
        exit;
    }

    if (preg_match('#^/customers/(\\d+)/update$#', $path, $matches) && $method === 'POST') {
        require_capability('customers.edit');
        verify_csrf();
        $customer = customer_find((int) $matches[1]);
        if (!$customer) { http_response_code(404); require dirname(__DIR__) . '/includes/not-found.php'; exit; }
        list($values, $formErrors) = validate_customer(customer_input_values($_POST));
        if (!empty($formErrors)) {
            http_response_code(422);
            $user = current_user();
            $formError = 'Periksa kembali kolom yang ditandai.';
            $formMode = 'edit';
            $formAction = '/customers/' . (int) $customer['id'] . '/update';
            require dirname(__DIR__) . '/includes/customer-form.php';
            exit;
        }
        $pdo = db();
        try {
            $pdo->beginTransaction();
            customer_save($values, (int) $customer['id']);
            customer_audit(current_user()['id'], 'customers.update', (int) $customer['id'], array('fields' => array_keys($values)));
            $pdo->commit();
            set_flash('success', 'Data pelanggan berhasil diperbarui.');
            redirect_to('/customers/' . (int) $customer['id']);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            error_log('Customer update failed: ' . $e->getMessage());
            http_response_code(500);
            $user = current_user();
            $formError = 'Data belum tersimpan. Periksa koneksi database lalu coba lagi.';
            $formMode = 'edit';
            $formAction = '/customers/' . (int) $customer['id'] . '/update';
            $formErrors = array();
            require dirname(__DIR__) . '/includes/customer-form.php';
            exit;
        }
    }

    if (preg_match('#^/customers/(\\d+)/delete$#', $path, $matches) && $method === 'POST') {
        require_capability('customers.delete');
        verify_csrf();
        $id = (int) $matches[1];
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $delete = $pdo->prepare('UPDATE customers SET deleted_at = NOW(), updated_at = NOW() WHERE id = :id AND deleted_at IS NULL');
            $delete->execute(array(':id' => $id));
            if ($delete->rowCount() < 1) { throw new RuntimeException('Pelanggan tidak ditemukan atau sudah dihapus.'); }
            customer_audit(current_user()['id'], 'customers.delete', $id);
            $pdo->commit();
            set_flash('success', 'Pelanggan dihapus dari daftar aktif. Riwayat kegiatan tetap dipertahankan.');
            redirect_to('/customers');
        } catch (Exception $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            set_flash('error', get_class($e) === 'RuntimeException' ? $e->getMessage() : 'Pelanggan tidak dapat dihapus.');
            redirect_to('/customers');
        }
    }

    if (preg_match('#^/customers/(\\d+)$#', $path, $matches) && $method === 'GET') {
        require_capability('customers.view');
        $customer = customer_find((int) $matches[1]);
        if (!$customer) { http_response_code(404); require dirname(__DIR__) . '/includes/not-found.php'; exit; }
        $user = current_user();
        require dirname(__DIR__) . '/includes/customer-show.php';
        exit;
    }
}

if ($path === '/' || $path === '/dashboard') {
    require_login();
    $user = current_user();
    require dirname(__DIR__) . '/includes/dashboard.php';
    exit;
}

http_response_code(404);
require dirname(__DIR__) . '/includes/not-found.php';
