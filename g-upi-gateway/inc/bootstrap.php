<?php
declare(strict_types=1);
// >>> Change this ONE line to your own brand name (admin > Site settings can override it later).
if (!defined('SITE_DEFAULT')) define('SITE_DEFAULT', 'D UPI Gateway');
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}
date_default_timezone_set('Asia/Kolkata');
define('ROOT', dirname(__DIR__));
define('DATA', getenv('GUPI_DATA_DIR') ?: ROOT . '/data');
define('UPLOADS', ROOT . '/uploads');
foreach ([DATA, UPLOADS] as $d) { if (!is_dir($d)) { @mkdir($d, 0755, true); } }
if (!file_exists(DATA . '/.htaccess')) { @file_put_contents(DATA . '/.htaccess', "Require all denied\nDeny from all\n"); }
if (!file_exists(UPLOADS . '/.htaccess')) { @file_put_contents(UPLOADS . '/.htaccess', "<FilesMatch \"\\.(php|phtml|phar|php5|php7)$\">\nRequire all denied\n</FilesMatch>\n"); }

/* ---------- database ---------- */
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('sqlite:' . DATA . '/gateway.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA busy_timeout=5000');
    install($pdo);
    return $pdo;
}
function install(PDO $pdo): void {
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS users(
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      username TEXT UNIQUE NOT NULL COLLATE NOCASE,
      email TEXT UNIQUE NOT NULL COLLATE NOCASE,
      password TEXT NOT NULL,
      role TEXT NOT NULL DEFAULT 'user',
      status TEXT NOT NULL DEFAULT 'active',
      api_key TEXT UNIQUE NOT NULL,
      premium_until INTEGER NOT NULL DEFAULT 0,
      brand_name TEXT,
      tagline TEXT DEFAULT 'Scan & pay with any UPI app',
      brand_color TEXT DEFAULT '#d7263d',
      logo TEXT,
      created_at INTEGER NOT NULL
    );
    CREATE TABLE IF NOT EXISTS apps(
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      user_id INTEGER NOT NULL,
      app_name TEXT NOT NULL,
      upi_id TEXT NOT NULL,
      payee_name TEXT NOT NULL,
      active INTEGER NOT NULL DEFAULT 1,
      created_at INTEGER NOT NULL
    );
    CREATE TABLE IF NOT EXISTS orders(
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      user_id INTEGER NOT NULL,
      order_id TEXT UNIQUE NOT NULL,
      amount REAL NOT NULL,
      note TEXT,
      redirect_url TEXT,
      app_id INTEGER,
      status TEXT NOT NULL DEFAULT 'pending',
      txn_id TEXT,
      created_at INTEGER NOT NULL,
      expires_at INTEGER NOT NULL,
      paid_at INTEGER
    );
    CREATE INDEX IF NOT EXISTS idx_orders_user ON orders(user_id,status);
    CREATE TABLE IF NOT EXISTS payments(
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      user_id INTEGER NOT NULL,
      order_id TEXT,
      amount REAL NOT NULL,
      app TEXT,
      txn_id TEXT NOT NULL,
      created_at INTEGER NOT NULL,
      UNIQUE(user_id,txn_id)
    );
    CREATE TABLE IF NOT EXISTS webhooks(
      user_id INTEGER PRIMARY KEY,
      url TEXT DEFAULT '',
      enabled INTEGER DEFAULT 1,
      ev_success INTEGER DEFAULT 1,
      ev_pending INTEGER DEFAULT 1,
      ev_failed INTEGER DEFAULT 1
    );
    CREATE TABLE IF NOT EXISTS webhook_logs(
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      user_id INTEGER NOT NULL,
      event TEXT, order_id TEXT, http_code INTEGER, ok INTEGER, created_at INTEGER
    );
    CREATE TABLE IF NOT EXISTS plans(
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      name TEXT NOT NULL, price REAL NOT NULL, days INTEGER NOT NULL,
      features TEXT, active INTEGER NOT NULL DEFAULT 1
    );
    CREATE TABLE IF NOT EXISTS premium_requests(
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      user_id INTEGER NOT NULL, plan_id INTEGER NOT NULL, amount REAL NOT NULL,
      utr TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'pending', created_at INTEGER NOT NULL
    );
    CREATE TABLE IF NOT EXISTS settings(k TEXT PRIMARY KEY, v TEXT);
    ");
    if (!(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn()) {
        $st = $pdo->prepare("INSERT INTO users(username,email,password,role,api_key,brand_name,created_at) VALUES(?,?,?,?,?,?,?)");
        $st->execute(['admin', 'admin@example.com', password_hash('Admin@12345', PASSWORD_DEFAULT), 'admin', bin2hex(random_bytes(16)), 'Admin', time()]);
        $pdo->exec("INSERT OR REPLACE INTO settings(k,v) VALUES('default_admin_pw','1')");
    }
    if (!(int)$pdo->query("SELECT COUNT(*) FROM plans")->fetchColumn()) {
        $st = $pdo->prepare("INSERT INTO plans(name,price,days,features) VALUES(?,?,?,?)");
        $st->execute(['1 Month', 49, 30, "Connect app\nAll orders working\nPayment links working"]);
        $st->execute(['2 Months', 99, 60, "Connect app\nAll orders working\nPayment links working\nBest value"]);
    }
    $defaults = ['site_name' => SITE_DEFAULT, 'site_tagline' => 'UPI QR and automatic payment verification for developers and businesses.',
        'admin_upi' => '', 'admin_payee' => '', 'support_telegram' => '', 'social_youtube' => '', 'social_instagram' => '', 'social_whatsapp' => '', 'guide_video' => '', 'order_expiry_min' => '5'];
    $st = $pdo->prepare("INSERT OR IGNORE INTO settings(k,v) VALUES(?,?)");
    foreach ($defaults as $k => $v) $st->execute([$k, $v]);
    $pdo->exec("UPDATE settings SET v='" . SITE_DEFAULT . "' WHERE k='site_name' AND v IN ('G UPI Gateway','My UPI Gateway')");
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }

/* ---------- helpers ---------- */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function setting(string $k, string $d = ''): string { $r = q('SELECT v FROM settings WHERE k=?', [$k])->fetch(); return $r ? (string)$r['v'] : $d; }
function set_setting(string $k, string $v): void { q('INSERT INTO settings(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v', [$k, $v]); }
function money($n, bool $dec = true): string { $n = (float)$n; return '₹' . number_format($n, ($dec || floor($n) != $n) ? 2 : 0); }
function base_path(): string {
    $d = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if (substr($d, -6) === '/admin') $d = substr($d, 0, -6);
    return $d;
}
function url(string $p = ''): string { return base_path() . '/' . ltrim($p, '/'); }
function abs_url(string $p = ''): string {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($p);
}
function redirect(string $p): void { header('Location: ' . (preg_match('#^https?://#', $p) ? $p : url($p))); exit; }
function json_out(array $a, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($a, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
function flash(string $m, string $t = 'ok'): void { $_SESSION['flash'][] = [$t, $m]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(20)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_csrf'] ?? ''))) { http_response_code(419); exit('Session expired. Go back, refresh the page and try again.'); }
}
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }

/* ---------- auth ---------- */
function current_user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $r = q('SELECT * FROM users WHERE id=?', [$_SESSION['uid']])->fetch();
        if ($r && $r['status'] === 'active') $u = $r; else unset($_SESSION['uid']);
    }
    return $u;
}
function require_login(): array { $u = current_user(); if (!$u) redirect('login.php'); return $u; }
function require_admin(): array { $u = require_login(); if ($u['role'] !== 'admin') { http_response_code(403); exit('Admins only.'); } return $u; }
function is_premium(array $u): bool { return $u['role'] === 'admin' || (int)$u['premium_until'] > time(); }

/* ---------- payments ---------- */
function upi_uri(string $vpa, string $name, float $amount, string $note, string $ref = ''): string {
    $p = ['pa' => $vpa, 'pn' => $name, 'am' => number_format($amount, 2, '.', ''), 'cu' => 'INR', 'tn' => $note];
    if ($ref !== '') $p['tr'] = $ref;
    return 'upi://pay?' . http_build_query($p, '', '&', PHP_QUERY_RFC3986);
}
function new_order_id(): string {
    do { $id = 'GUPI' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 5)); } while (q('SELECT 1 FROM orders WHERE order_id=?', [$id])->fetch());
    return $id;
}
function safe_url(string $u): bool {
    $p = parse_url($u);
    if (!$p || empty($p['host']) || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true)) return false;
    $ip = gethostbyname($p['host']);
    return (bool)filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
}
function order_payload(array $o, ?string $app = null): array {
    return ['order_id' => $o['order_id'], 'amount' => (float)$o['amount'], 'status' => $o['status'], 'txn_id' => $o['txn_id'], 'app' => $app,
        'note' => $o['note'], 'created_at' => date('c', (int)$o['created_at']), 'paid_at' => $o['paid_at'] ? date('c', (int)$o['paid_at']) : null];
}
function send_webhook(int $uid, string $event, array $o, ?string $app = null, bool $force = false): int {
    $w = q('SELECT * FROM webhooks WHERE user_id=?', [$uid])->fetch();
    if (!$w || $w['url'] === '' || (!$force && !$w['enabled'])) return 0;
    $map = ['payment.success' => 'ev_success', 'payment.pending' => 'ev_pending', 'payment.failed' => 'ev_failed'];
    if (!$force && (empty($map[$event]) || !$w[$map[$event]])) return 0;
    if (!safe_url($w['url']) || !function_exists('curl_init')) return 0;
    $u = q('SELECT api_key FROM users WHERE id=?', [$uid])->fetch();
    $body = json_encode(['event' => $event, 'data' => order_payload($o, $app)], JSON_UNESCAPED_SLASHES);
    $ch = curl_init($w['url']);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-GUPI-Event: ' . $event, 'X-GUPI-Signature: ' . hash_hmac('sha256', $body, $u['api_key'])]]);
    curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    q('INSERT INTO webhook_logs(user_id,event,order_id,http_code,ok,created_at) VALUES(?,?,?,?,?,?)', [$uid, $event, $o['order_id'], $code, ($code >= 200 && $code < 300) ? 1 : 0, time()]);
    q('DELETE FROM webhook_logs WHERE user_id=? AND id NOT IN (SELECT id FROM webhook_logs WHERE user_id=? ORDER BY id DESC LIMIT 200)', [$uid, $uid]);
    return $code;
}
/** pending -> success|failed|expired. Returns true if changed. */
function finish_order(array $o, string $status, ?string $txn = null, ?string $app = null): bool {
    if ($o['status'] !== 'pending') return false;
    $n = q("UPDATE orders SET status=?, txn_id=COALESCE(?,txn_id), paid_at=? WHERE id=? AND status='pending'", [$status, $txn, $status === 'success' ? time() : null, $o['id']])->rowCount();
    if (!$n) return false;
    $o2 = q('SELECT * FROM orders WHERE id=?', [$o['id']])->fetch();
    send_webhook((int)$o['user_id'], $status === 'success' ? 'payment.success' : 'payment.failed', $o2, $app);
    return true;
}
function expire_orders(): void {
    $rows = q("SELECT * FROM orders WHERE status='pending' AND expires_at<? LIMIT 30", [time()])->fetchAll();
    foreach ($rows as $o) finish_order($o, 'expired');
}
function create_order(array $u, float $amount, string $note = '', string $redirect = '', int $expiryMin = 0): array {
    $app = q('SELECT * FROM apps WHERE user_id=? AND active=1 ORDER BY id LIMIT 1', [$u['id']])->fetch();
    if (!$app) throw new RuntimeException('Connect an app first');
    if ($expiryMin <= 0) $expiryMin = max(1, (int)setting('order_expiry_min', '5'));
    $oid = new_order_id(); $now = time();
    q('INSERT INTO orders(user_id,order_id,amount,note,redirect_url,app_id,created_at,expires_at) VALUES(?,?,?,?,?,?,?,?)',
        [$u['id'], $oid, round($amount, 2), mb_substr($note, 0, 120), $redirect, $app['id'], $now, $now + $expiryMin * 60]);
    $o = q('SELECT * FROM orders WHERE order_id=?', [$oid])->fetch();
    send_webhook((int)$u['id'], 'payment.pending', $o);
    return $o;
}
