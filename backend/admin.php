<?php
declare(strict_types=1);
require __DIR__ . '/api/db.php';
az_security_headers();
session_set_cookie_params([
    'httponly' => true, 'samesite' => 'Lax',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
]);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
if (!empty($_SESSION['admin']) && time() - ($_SESSION['seen'] ?? 0) > 3600) { session_destroy(); session_start(); }
$_SESSION['seen'] = time();
$e = static fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$err = '';
try { $pdo = az_pdo(); } catch (Throwable $ex) { die('الداتابيز غير مهيأة بعد.'); }

if (isset($_GET['logout'])) { session_destroy(); header('Location: admin.php'); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && empty($_SESSION['admin'])) {
    $ipHash = az_ip_hash();
    $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_hash=? AND success=0 AND created_at > (NOW() - INTERVAL 15 MINUTE)');
    $st->execute([$ipHash]);
    if ((int)$st->fetchColumn() >= 5) {
        $err = 'محاولات كثيرة. انتظر 15 دقيقة.';
    } else {
        $user = trim($_POST['username'] ?? '');
        $st = $pdo->prepare('SELECT * FROM admin_users WHERE username = ?');
        $st->execute([$user]);
        $u = $st->fetch();
        $ok = $u && password_verify($_POST['password'] ?? '', $u['password_hash']);
        $pdo->prepare('INSERT INTO login_attempts (ip_hash, username, success) VALUES (?,?,?)')
            ->execute([$ipHash, mb_substr($user, 0, 80), $ok ? 1 : 0]);
        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['admin'] = $u['username'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: admin.php'); exit;
        }
        $err = 'بيانات الدخول غير صحيحة.';
    }
}

if (empty($_SESSION['admin'])) { ?>
<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1"><title>لوحة تحكم أكوا زين</title>
<style>body{font-family:system-ui;background:#E8DCC4;color:#2E333B;display:grid;place-items:center;min-height:100vh;margin:0}
.card{background:#fff;padding:32px;border-radius:20px;max-width:420px;width:92%}.bar{height:6px;background:#1ABC9C;border-radius:99px}
label{display:block;margin:16px 0 6px;font-weight:700}input{width:100%;padding:12px;border:1px solid #ccc;border-radius:10px;box-sizing:border-box}
button{margin-top:20px;background:#F28C28;border:0;padding:14px 28px;border-radius:99px;font-weight:700;cursor:pointer}.err{color:#b00020}</style>
<body><div class="card"><div class="bar"></div><h1>لوحة تحكم أكوا زين</h1>
<?php if ($err): ?><p class="err"><?= $e($err) ?></p><?php endif; ?>
<form method="post"><label>اسم المستخدم</label><input name="username" required autocomplete="username">
<label>كلمة المرور</label><input name="password" type="password" required autocomplete="current-password">
<button>دخول</button></form></div></body></html>
<?php exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('CSRF');
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'status'
        && in_array($_POST['status'] ?? '', ['new','contacted','quoted','won','lost','spam'], true)) {
        $pdo->prepare('UPDATE requests SET status=? WHERE id=?')->execute([$_POST['status'], $id]);
    }
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM requests WHERE id=?')->execute([$id]);
    }
    header('Location: admin.php'); exit;
}

$status = in_array($_GET['status'] ?? '', ['new','contacted','quoted','won','lost','spam'], true) ? $_GET['status'] : '';
$q = mb_substr(trim($_GET['q'] ?? ''), 0, 80);
$sql = 'SELECT * FROM requests WHERE 1=1'; $args = [];
if ($status !== '') { $sql .= ' AND status=?'; $args[] = $status; }
if ($q !== '') { $sql .= ' AND (name LIKE ? OR phone LIKE ? OR company LIKE ?)'; $args = [...$args, "%$q%", "%$q%", "%$q%"]; }
$sql .= ' ORDER BY created_at DESC LIMIT 500';
$st = $pdo->prepare($sql); $st->execute($args); $rows = $st->fetchAll();

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=aquazain-requests.csv');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['id','type','name','phone','email','company','city','project_type','details','status','created_at']);
    foreach ($rows as $r) {
        $row = [];
        foreach (['id','type','name','phone','email','company','city','project_type','details','status','created_at'] as $k) {
            $v = (string)($r[$k] ?? '');
            if ($v !== '' && str_contains('=+-@', $v[0])) $v = "'" . $v; // CSV formula injection guard
            $row[] = $v;
        }
        fputcsv($out, $row);
    }
    exit;
}
$counts = $pdo->query('SELECT status, COUNT(*) c FROM requests GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1"><title>طلبات أكوا زين</title>
<style>body{font-family:system-ui;background:#E8DCC4;color:#2E333B;margin:0;padding:24px}
.card{background:#fff;border-radius:16px;padding:18px;margin:14px 0}button{background:#1ABC9C;border:0;padding:8px 16px;border-radius:99px;cursor:pointer}
.del{background:#b00020;color:#fff}a{color:#13866F;font-weight:700}input,select{padding:10px;border-radius:10px;border:1px solid #ccc}</style>
<body><h1>طلبات أكوا زين</h1>
<p>جديد: <?= (int)($counts['new'] ?? 0) ?> · الكل المعروض: <?= count($rows) ?>
· <a href="?export=csv">تصدير CSV</a> · <a href="?logout=1">خروج</a></p>
<form method="get"><input name="q" value="<?= $e($q) ?>" placeholder="بحث بالاسم أو الجوال">
<select name="status"><option value="">كل الحالات</option>
<?php foreach (['new','contacted','quoted','won','lost','spam'] as $s): ?>
<option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
<button>فلترة</button></form>
<?php foreach ($rows as $r): ?><article class="card">
<b>#<?= (int)$r['id'] ?> — <?= $e($r['name']) ?></b> · <?= $e($r['phone']) ?> · <?= $e($r['created_at']) ?><br>
<?= $e($r['company']) ?> <?= $e($r['city']) ?> <?= $e($r['project_type']) ?><br>
<p><?= nl2br($e($r['details'])) ?></p>
<form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?= $e($_SESSION['csrf']) ?>">
<input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<select name="status"><?php foreach (['new','contacted','quoted','won','lost','spam'] as $s): ?>
<option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
<button>حفظ الحالة</button></form>
<form method="post" style="display:inline" onsubmit="return confirm('حذف الطلب نهائيًا؟')">
<input type="hidden" name="csrf" value="<?= $e($_SESSION['csrf']) ?>">
<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<button class="del">حذف</button></form></article><?php endforeach; ?>
</body></html>
