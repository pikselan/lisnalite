<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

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

if ($path === '/' || $path === '/dashboard') {
    require_login();
    $user = current_user();
    require dirname(__DIR__) . '/includes/dashboard.php';
    exit;
}

http_response_code(404);
require dirname(__DIR__) . '/includes/not-found.php';
