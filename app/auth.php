<?php
function auth_login($email, $password)
{
    $pdo = db();
    $email = strtolower(trim($email));
    $emailHash = hash('sha256', $email);
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
    $ipHash = hash('sha256', $ip);

    $recent = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE email_hash = :email_hash AND ip_hash = :ip_hash AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
    $recent->execute(array(':email_hash' => $emailHash, ':ip_hash' => $ipHash));
    if ((int) $recent->fetchColumn() >= 10) {
        return false;
    }

    $stmt = $pdo->prepare('SELECT u.id, u.password_hash FROM users u INNER JOIN user_roles ur ON ur.user_id = u.id WHERE u.email = :email AND u.is_active = 1 LIMIT 1');
    $stmt->execute(array(':email' => $email));
    $record = $stmt->fetch();
    if (!$record || !password_verify($password, $record['password_hash'])) {
        $failed = $pdo->prepare('INSERT INTO login_attempts (email_hash, ip_hash) VALUES (:email_hash, :ip_hash)');
        $failed->execute(array(':email_hash' => $emailHash, ':ip_hash' => $ipHash));
        $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 2 DAY)');
        return false;
    }

    $clear = $pdo->prepare('DELETE FROM login_attempts WHERE email_hash = :email_hash AND ip_hash = :ip_hash');
    $clear->execute(array(':email_hash' => $emailHash, ':ip_hash' => $ipHash));
    $update = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
    $update->execute(array(':id' => $record['id']));
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $record['id'];
    unset($_SESSION['_csrf']);
    return true;
}

function auth_logout()
{
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
