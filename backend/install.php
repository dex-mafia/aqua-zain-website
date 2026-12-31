<?php
declare(strict_types=1);
require __DIR__ . '/api/db.php';
az_security_headers();
$msg = ''; $err = '';
try {
    $pdo = az_pdo();
    $sql = file_get_contents(__DIR__ . '/database.sql');
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        if (str_starts_with($stmt, '--')) $stmt = preg_replace('/^--.*$/m', '', $stmt);
        if (trim($stmt) !== '') $pdo->exec($stmt);
    }
    $count = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
    if ($count > 0) {
        $err = 'تم التثبيت من قبل. احذف install.php من السيرفر الآن.';
    } elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $user = trim($_POST['username'] ?? '');
        $pass = $_POST['password'] ?? '';
        if (mb_strlen($user) < 3 || mb_strlen($pass) < 12) {
            $err = 'اسم المستخدم 3 أحرف على الأقل وكلمة المرور 12 حرفًا على الأقل.';
        } else {
            $st = $pdo->prepare('INSERT INTO admin_users (username, password_hash) VALUES (?, ?)');
            $st->execute([$user, password_hash($pass, PASSWORD_DEFAULT)]);
            $msg = 'تم إنشاء حساب المدير. احذف install.php من السيرفر فورًا.';
        }
    }
} catch (Throwable $e) {
    $err = 'الداتابيز غير مهيأة: أنشئ api/config.php من config.example.php أولًا.';
}
$e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>تثبيت أكوا زين</title>
<style>body{font-family:system-ui;background:#E8DCC4;color:#2E333B;display:grid;place-items:center;min-height:100vh;margin:0}
.card{background:#fff;padding:32px;border-radius:20px;max-width:420px;width:92%}.bar{height:6px;background:#1ABC9C;border-radius:99px}
label{display:block;margin:16px 0 6px;font-weight:700}input{width:100%;padding:12px;border:1px solid #ccc;border-radius:10px;box-sizing:border-box}
button{margin-top:20px;background:#F28C28;border:0;padding:14px 28px;border-radius:99px;font-weight:700;cursor:pointer}
.ok{color:#13866F}.err{color:#b00020}</style>
<body><div class="card"><div class="bar"></div><h1>تثبيت أكوا زين</h1>
<?php if ($msg): ?><p class="ok"><?= $e($msg) ?></p><p><a href="admin.php">فتح لوحة التحكم</a></p>
<?php else: ?><?php if ($err): ?><p class="err"><?= $e($err) ?></p><?php endif; ?>
<form method="post"><label>اسم مستخدم المدير</label><input name="username" required autocomplete="username">
<label>كلمة مرور قوية (12+)</label><input name="password" type="password" minlength="12" required autocomplete="new-password">
<button>إنشاء الحساب</button></form><?php endif; ?></div></body></html>
