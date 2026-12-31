<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
az_security_headers();
header('Content-Type: application/json; charset=utf-8');

function az_json(array $data, int $code = 200): never {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') az_json(['ok' => false, 'error' => 'method'], 405);

// Same-origin only: reject cross-site POSTs when Origin/Referer is present.
$host = $_SERVER['HTTP_HOST'] ?? '';
foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $k) {
    if (!empty($_SERVER[$k])) {
        $h = parse_url($_SERVER[$k], PHP_URL_HOST);
        if ($h && $host && strcasecmp($h, explode(':', $host)[0]) !== 0) {
            az_json(['ok' => false, 'error' => 'origin'], 403);
        }
        break;
    }
}

$raw = file_get_contents('php://input', false, null, 0, 32769);
if ($raw === false || strlen($raw) > 32768) az_json(['ok' => false, 'error' => 'too_large'], 413);
$data = json_decode($raw, true);
if (!is_array($data)) $data = $_POST;
if (!is_array($data) || !$data) az_json(['ok' => false, 'error' => 'bad_request'], 400);

// Honeypot: bots fill the hidden "website" field. Pretend success, store nothing.
if (!empty($data['website'])) az_json(['ok' => true]);

$clean = static function ($v, int $max): string {
    $v = is_string($v) ? trim($v) : '';
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return mb_substr($v, 0, $max);
};

$name    = $clean($data['name'] ?? '', 120);
$phone   = $clean($data['phone'] ?? '', 32);
$email   = $clean($data['email'] ?? '', 190);
$company = $clean($data['company'] ?? '', 160);
$city    = $clean($data['city'] ?? '', 160);
$ptype   = $clean($data['project_type'] ?? ($data['type'] ?? ''), 120);
$details = $clean($data['details'] ?? ($data['msg'] ?? ''), 4000);
$lang    = (($data['lang'] ?? 'ar') === 'en') ? 'en' : 'ar';
$type    = in_array($data['kind'] ?? 'contact', ['contact', 'quote', 'studio', 'tender', 'visit'], true)
    ? $data['kind'] : 'contact';

if (mb_strlen($name) < 2) az_json(['ok' => false, 'error' => 'name'], 422);
$digits = preg_replace('/\D+/', '', $phone);
if (strlen($digits) < 9 || strlen($digits) > 15) az_json(['ok' => false, 'error' => 'phone'], 422);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) az_json(['ok' => false, 'error' => 'email'], 422);

try {
    $pdo = az_pdo();
    $ipHash = az_ip_hash();

    // Rate limit: max 10 stored requests per IP per 10 minutes.
    $st = $pdo->prepare('SELECT COUNT(*) FROM requests WHERE ip_hash = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)');
    $st->execute([$ipHash]);
    if ((int)$st->fetchColumn() >= 10) az_json(['ok' => false, 'error' => 'rate_limit'], 429);

    $st = $pdo->prepare(
        'INSERT INTO requests (type,name,phone,email,company,city,project_type,details,lang,ip_hash,user_agent)
         VALUES (?,?,?,?,?,?,?,?,?,?,?)'
    );
    $st->execute([
        $type, $name, $phone, $email ?: null, $company ?: null, $city ?: null,
        $ptype ?: null, $details ?: null, $lang, $ipHash,
        mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);
    az_json(['ok' => true, 'id' => (int)$pdo->lastInsertId()], 201);
} catch (Throwable $e) {
    error_log('aquazain submit: ' . $e->getMessage());
    az_json(['ok' => false, 'error' => 'server'], 503);
}
