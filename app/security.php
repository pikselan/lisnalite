<?php
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect_to($path)
{
    header('Location: ' . $path, true, 303);
    exit;
}

function csrf_token()
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function verify_csrf()
{
    $sent = isset($_POST['_csrf']) ? (string) $_POST['_csrf'] : '';
    $known = isset($_SESSION['_csrf']) ? (string) $_SESSION['_csrf'] : '';
    if ($known === '' || $sent === '' || !hash_equals($known, $sent)) {
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Muat ulang halaman dan coba lagi.');
    }
}

function current_user()
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT u.id, u.name, u.email, u.is_active, r.name AS role FROM users u INNER JOIN user_roles ur ON ur.user_id = u.id INNER JOIN roles r ON r.id = ur.role_id WHERE u.id = :id LIMIT 1');
    $stmt->execute(array(':id' => (int) $_SESSION['user_id']));
    $user = $stmt->fetch();
    if (!$user || (int) $user['is_active'] !== 1) {
        $_SESSION = array();
        session_regenerate_id(true);
        return null;
    }
    return $user;
}

function require_login()
{
    if (!current_user()) {
        redirect_to('/login');
    }
}

function can($capability)
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    $role = $user['role'];
    $permissions = array(
        'superadmin' => array('*'),
        'admin' => array('users.manage_limited', 'customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'customers.import', 'customers.export', 'activities.view', 'activities.create', 'activities.edit', 'activities.delete', 'activities.export', 'settings.manage'),
        'staff' => array('users.create_petugas', 'customers.view', 'customers.create', 'customers.edit', 'customers.import', 'customers.export', 'activities.view', 'activities.create', 'activities.edit', 'activities.delete', 'activities.export'),
        'petugas' => array('activities.view', 'activities.create', 'activities.edit', 'activities.export'),
    );
    return in_array('*', $permissions[$role] ?? array(), true) || in_array($capability, $permissions[$role] ?? array(), true);
}

function require_capability($capability)
{
    require_login();
    if (!can($capability)) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}
