<?php
require __DIR__ . '/inc/bootstrap.php';
$cid = getenv('GOOGLE_CLIENT_ID') ?: '';
$sec = getenv('GOOGLE_CLIENT_SECRET') ?: '';
if ($cid === '' || $sec === '') { flash('Google sign-in is not set up yet.', 'err'); redirect('login.php'); }
$redir = abs_url('google-login.php');

function g_post(string $u, array $f): array {
    $ch = curl_init($u);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($f), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    $r = curl_exec($ch); curl_close($ch);
    return json_decode((string)$r, true) ?: [];
}
function g_get(string $u, string $tok): array {
    $ch = curl_init($u);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tok]]);
    $r = curl_exec($ch); curl_close($ch);
    return json_decode((string)$r, true) ?: [];
}

if (!isset($_GET['code'])) {
    if (isset($_GET['error'])) { redirect('login.php'); }
    $_SESSION['g_state'] = bin2hex(random_bytes(16));
    redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => $cid, 'redirect_uri' => $redir, 'response_type' => 'code',
        'scope' => 'openid email profile', 'state' => $_SESSION['g_state'], 'prompt' => 'select_account']));
}

if (!hash_equals($_SESSION['g_state'] ?? '', (string)($_GET['state'] ?? ''))) { flash('Google login expired. Try again.', 'err'); redirect('login.php'); }
unset($_SESSION['g_state']);
$t = g_post('https://oauth2.googleapis.com/token', ['code' => $_GET['code'], 'client_id' => $cid, 'client_secret' => $sec, 'redirect_uri' => $redir, 'grant_type' => 'authorization_code']);
if (empty($t['access_token'])) { flash('Google login failed. Check Client ID/Secret and redirect URI.', 'err'); redirect('login.php'); }
$g = g_get('https://openidconnect.googleapis.com/v1/userinfo', $t['access_token']);
$email = strtolower((string)($g['email'] ?? ''));
if ($email === '' || empty($g['email_verified'])) { flash('Google account email not verified.', 'err'); redirect('login.php'); }

$u = q('SELECT * FROM users WHERE email=?', [$email])->fetch();
if (!$u) {
    $base = preg_replace('/[^A-Za-z0-9._-]/', '', (string)strstr($email, '@', true)) ?: 'user';
    $base = substr($base, 0, 24); if (strlen($base) < 3) $base .= 'usr';
    $un = $base; $i = 0;
    while (q('SELECT 1 FROM users WHERE username=?', [$un])->fetch()) { $un = $base . random_int(100, 9999); if (++$i > 20) break; }
    q('INSERT INTO users(username,email,password,api_key,brand_name,created_at) VALUES(?,?,?,?,?,?)',
        [$un, $email, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), bin2hex(random_bytes(16)), (string)($g['name'] ?? $un), time()]);
    $u = q('SELECT * FROM users WHERE email=?', [$email])->fetch();
}
if ($u['status'] !== 'active') { flash('This account is blocked. Contact support.', 'err'); redirect('login.php'); }
session_regenerate_id(true);
$_SESSION['uid'] = (int)$u['id'];
redirect('dashboard.php');
