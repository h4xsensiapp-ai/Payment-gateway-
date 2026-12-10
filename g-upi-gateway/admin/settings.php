<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/layout.php';
$me = require_admin();
$fields = ['site_name' => 'Site name', 'site_tagline' => 'Footer tagline', 'admin_upi' => 'Your UPI ID (receives Premium payments)', 'admin_payee' => 'Name on your UPI account',
    'order_expiry_min' => 'Default order expiry (minutes)', 'support_telegram' => 'Telegram link (support button)', 'social_youtube' => 'YouTube link', 'social_instagram' => 'Instagram link', 'social_whatsapp' => 'WhatsApp link', 'guide_video' => 'Setup guide video link (shown on dashboard)'];
if (is_post()) {
    csrf_check();
    $err = '';
    $v = [];
    foreach ($fields as $k => $_) $v[$k] = trim((string)($_POST[$k] ?? ''));
    if ($v['site_name'] === '') $err = 'Site name is required.';
    elseif ($v['admin_upi'] !== '' && !preg_match('/^[A-Za-z0-9._-]{2,64}@[A-Za-z][A-Za-z0-9.-]{1,30}$/', $v['admin_upi'])) $err = 'Enter a valid UPI ID, like name@bank.';
    elseif ((int)$v['order_expiry_min'] < 1 || (int)$v['order_expiry_min'] > 1440) $err = 'Order expiry must be 1 to 1440 minutes.';
    else foreach (['support_telegram', 'social_youtube', 'social_instagram', 'social_whatsapp', 'guide_video'] as $k) if ($v[$k] !== '' && !preg_match('#^https?://#i', $v[$k])) $err = 'Links must start with http:// or https://';
    if ($err) flash($err, 'err'); else { foreach ($v as $k => $x) set_setting($k, $x); flash('Settings saved.'); }
    redirect('admin/settings.php');
}
page_start($me, 'Site settings', 'a_set', 'admin');
?>
<div><h1>Site settings</h1></div>
<form method="post" class="card col"><?= csrf_field() ?>
<?php foreach ($fields as $k => $l): ?><div><label><?= e($l) ?></label><input class="inp" name="<?= e($k) ?>" value="<?= e(setting($k)) ?>"></div><?php endforeach; ?>
<button class="btn block">Save settings</button></form>
<?php page_end();
