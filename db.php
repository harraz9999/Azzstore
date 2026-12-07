<?php
// db.php - Sambungan Pangkalan Data MySQL & Keselamatan Teras Azzstore
date_default_timezone_set('Asia/Kuala_Lumpur');
require_once __DIR__ . '/security.php';
azzstoreStartSecureSession();

$dbConfig = [
    'host'     => getenv('AZZSTORE_DB_HOST') ?: 'localhost',
    'dbname'   => getenv('AZZSTORE_DB_NAME') ?: 'azzstore_db',
    'username' => getenv('AZZSTORE_DB_USER') ?: 'root',
    'password' => getenv('AZZSTORE_DB_PASS') !== false ? getenv('AZZSTORE_DB_PASS') : '',
];

$localConfigFile = __DIR__ . '/config/db.local.php';
if (is_file($localConfigFile)) {
    $loadedConfig = include $localConfigFile;
    if (is_array($loadedConfig)) {
        foreach (['host', 'dbname', 'username', 'password'] as $k) {
            if (array_key_exists($k, $loadedConfig)) {
                $dbConfig[$k] = (string)$loadedConfig[$k];
            }
        }
        if (!empty($loadedConfig['app_key']) && !defined('AZZSTORE_APP_KEY')) {
            define('AZZSTORE_APP_KEY', (string)$loadedConfig['app_key']);
        }
        if (!empty($loadedConfig['app_url']) && !defined('AZZSTORE_APP_URL')) {
            define('AZZSTORE_APP_URL', (string)$loadedConfig['app_url']);
        }
    }
}

try {
    $pdo = new PDO(
        "mysql:host={$dbConfig['host']};dbname={$dbConfig['dbname']};charset=utf8mb4",
        $dbConfig['username'],
        $dbConfig['password'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    require_once __DIR__ . '/store-init.php';
} catch (PDOException $e) {
    azzstoreLogServerError('db_connect', $e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode([
        'status'  => 'error',
        'message' => 'Ralat sambungan pelayan pangkalan data. Sila cuba sebentar lagi.'
    ]);
    exit;
}
?>
