<?php
$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = (int) (getenv('DB_PORT') ?: 3307);
$db   = getenv('DB_NAME') ?: 'campus_placement_ats';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$charset = 'utf8mb4';

$dbUrl = getenv('DATABASE_URL') ?: getenv('MYSQL_URL');
if ($dbUrl) {
    $parts = parse_url($dbUrl);
    if ($parts !== false) {
        $host = $parts['host'] ?? $host;
        $port = (int) ($parts['port'] ?? 3306);
        $user = isset($parts['user']) ? urldecode($parts['user']) : $user;
        $pass = isset($parts['pass']) ? urldecode($parts['pass']) : $pass;
        if (!empty($parts['path'])) {
            $db = ltrim($parts['path'], '/');
        }
    }
}

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

$sslCa = getenv('DB_SSL_CA');
if ($sslCa && is_file($sslCa) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
    $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
}

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log('Database connection error: ' . $e->getMessage());
    exit('Database connection failed. Check config/database.php and import database.sql.');
}
