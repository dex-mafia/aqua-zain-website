<?php
declare(strict_types=1);

function az_config(): array {
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/config.php';
        if (!is_file($file)) throw new RuntimeException('not_configured');
        $cfg = require $file;
        if (!is_array($cfg) || empty($cfg['db_name']) || str_contains((string)$cfg['db_name'], 'CHANGE_ME')) {
            throw new RuntimeException('not_configured');
        }
    }
    return $cfg;
}

function az_pdo(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $c = az_config();
        $dsn = 'mysql:host=' . $c['db_host'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function az_ip_hash(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $salt = (string)(az_config()['ip_salt'] ?? 'aquazain');
    return hash('sha256', $salt . '|' . $ip);
}

function az_security_headers(): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
}
