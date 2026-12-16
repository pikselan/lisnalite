<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

try {
    $pdo = db();
    $pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(120) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $files = glob(dirname(__DIR__) . '/database/migrations/*.sql');
    sort($files, SORT_STRING);
    foreach ($files as $file) {
        $version = basename($file);
        $check = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE version = :version');
        $check->execute(array(':version' => $version));
        if ($check->fetchColumn()) {
            echo "skip {$version}\n";
            continue;
        }
        $contents = file_get_contents($file);
        $statements = preg_split('/;\s*(?:\r?\n|$)/', $contents);
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if ($statement !== '') {
                $pdo->exec($statement);
            }
        }
        $insert = $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(array(':version' => $version));
        echo "applied {$version}\n";
    }
    echo "Migration selesai.\n";
} catch (Exception $e) {
    fwrite(STDERR, 'Migration gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
