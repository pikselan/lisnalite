<?php
/* PHP 7.3 compatible environment-backed configuration. */
function app_env($name, $default)
{
    $value = getenv($name);
    return $value === false ? $default : $value;
}

return array(
    'name' => 'AMR dan Assesment Lisna',
    'env' => app_env('APP_ENV', 'production'),
    'debug' => app_env('APP_DEBUG', '0') === '1',
    'url' => rtrim(app_env('APP_URL', 'http://localhost:8000'), '/'),
    'key' => app_env('APP_KEY', 'development-only-change-this-key'),
    'database' => array(
        'host' => app_env('DB_HOST', '127.0.0.1'),
        'port' => app_env('DB_PORT', '3306'),
        'name' => app_env('DB_NAME', 'amr_assessment_lisna'),
        'user' => app_env('DB_USER', 'root'),
        'pass' => app_env('DB_PASS', ''),
        'charset' => app_env('DB_CHARSET', 'utf8mb4'),
    ),
);
