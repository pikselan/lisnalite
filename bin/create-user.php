<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

$options = getopt('', array('name:', 'email:', 'role:'));
$name = isset($options['name']) ? trim($options['name']) : '';
$email = isset($options['email']) ? strtolower(trim($options['email'])) : '';
$role = isset($options['role']) ? trim($options['role']) : '';
$allowedRoles = array('superadmin', 'admin', 'staff', 'petugas');
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, $allowedRoles, true)) {
    fwrite(STDERR, "Gunakan: php bin/create-user.php --name='Nama' --email=nama@instansi.go.id --role=superadmin|admin|staff|petugas\n");
    exit(2);
}
$isTty = function_exists('posix_isatty') && posix_isatty(STDIN);
if ($isTty) {
    exec('stty -echo');
}
fwrite(STDOUT, 'Password baru (minimal 12 karakter): ');
$password = trim((string) fgets(STDIN));
if ($isTty) {
    exec('stty echo');
    fwrite(STDOUT, "\n");
}
if (strlen($password) < 12) {
    fwrite(STDERR, "Password minimal 12 karakter.\n");
    exit(2);
}

try {
    $pdo = db();
    $pdo->beginTransaction();
    $insert = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :password_hash)');
    $insert->execute(array(':name' => $name, ':email' => $email, ':password_hash' => password_hash($password, PASSWORD_DEFAULT)));
    $userId = $pdo->lastInsertId();
    $roleQuery = $pdo->prepare('SELECT id FROM roles WHERE name = :name');
    $roleQuery->execute(array(':name' => $role));
    $roleId = $roleQuery->fetchColumn();
    if (!$roleId) {
        throw new RuntimeException('Role tidak ada. Jalankan migrasi terlebih dahulu.');
    }
    $assign = $pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)');
    $assign->execute(array(':user_id' => $userId, ':role_id' => $roleId));
    $pdo->commit();
    echo "Akun berhasil dibuat: {$email} ({$role}).\n";
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Gagal membuat akun: ' . $e->getMessage() . "\n");
    exit(1);
}
