<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
az_security_headers();
header('Content-Type: application/json; charset=utf-8');
try {
    az_pdo()->query('SELECT 1');
    echo json_encode(['ok' => true, 'db' => 'up']);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'db' => 'down']);
}
